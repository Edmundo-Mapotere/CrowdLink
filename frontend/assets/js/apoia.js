/* =========================================================
   Apoia — Núcleo do front-end (HTML + Bootstrap 5 + jQuery)
   - Ligação à API JSON (backend/api/index.php)
   - Sessão, CSRF e layout injectado (header, sidebar, topbar, footer)
   - Tema claro/escuro, ícones, formatação, validação JS e modais
   ========================================================= */
(function ($) {
    'use strict';

    const Apoia = (window.Apoia = {});

    /* ---------- 0. Caminho da API e da raiz do projecto ---------- */
    const scriptAtual = document.currentScript || document.querySelector('script[src*="assets/js/apoia.js"]');
    const srcScript = scriptAtual ? scriptAtual.getAttribute('src') : 'assets/js/apoia.js';
    /* O script está em frontend/assets/js/ — a raiz do projecto está três níveis acima. */
    Apoia.raiz = new URL('../../../', new URL(srcScript, window.location.href)).href;
    Apoia.apiUrl = Apoia.raiz + 'backend/api/index.php';
    Apoia.csrf = '';
    Apoia.utilizador = null;
    Apoia.naoLidas = 0;
    Apoia.notificacoes = [];

    /* Constrói um endereço dentro do projecto (ex.: uploads/...). */
    Apoia.url = function (caminho) {
        if (!caminho) return '';
        if (/^(https?:)?\/\//i.test(caminho) || /^data:/i.test(caminho)) return caminho;
        return Apoia.raiz + String(caminho).replace(/^\/+/, '');
    };

    /* Constrói um endereço dentro de frontend/ (funciona a partir de frontend/ e de frontend/admin/). */
    Apoia.appUrl = function (caminho) {
        return Apoia.raiz + 'frontend/' + String(caminho || '').replace(/^\/+/, '');
    };

    /* ---------- 1. Segurança e formatação ---------- */
    Apoia.esc = function (valor) {
        return String(valor === null || valor === undefined ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    const nf0 = new Intl.NumberFormat('pt-PT', { maximumFractionDigits: 0 });
    const nf2 = new Intl.NumberFormat('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    Apoia.numero = function (v) { return nf0.format(Number(v) || 0); };
    Apoia.mt = function (v) { return nf0.format(Number(v) || 0) + ' MT'; };
    Apoia.mt2 = function (v) { return nf2.format(Number(v) || 0) + ' MT'; };

    Apoia.dataCurta = function (data) {
        if (!data) return '—';
        const p = String(data).substring(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : String(data);
    };

    const MESES = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    Apoia.dataLonga = function (data) {
        if (!data) return '—';
        const p = String(data).substring(0, 10).split('-');
        if (p.length !== 3) return Apoia.dataCurta(data);
        const mes = MESES[parseInt(p[1], 10) - 1] || p[1];
        return parseInt(p[2], 10) + ' ' + mes + ' ' + p[0];
    };

    Apoia.pct = function (arrecadado, meta) {
        if (!meta || Number(meta) <= 0) return 0;
        return Math.min(100, Math.round((Number(arrecadado) / Number(meta)) * 100));
    };

    function doisDigitos(n) { return String(n).padStart(2, '0'); }
    Apoia.hoje = function () {
        const d = new Date();
        return d.getFullYear() + '-' + doisDigitos(d.getMonth() + 1) + '-' + doisDigitos(d.getDate());
    };
    Apoia.amanha = function () {
        const d = new Date();
        d.setDate(d.getDate() + 1);
        return d.getFullYear() + '-' + doisDigitos(d.getMonth() + 1) + '-' + doisDigitos(d.getDate());
    };

    Apoia.parametro = function (nome) {
        return new URLSearchParams(window.location.search).get(nome);
    };

    /* ---------- 2. Ícones (sprite SVG) ---------- */
    const SPRITE =
        '<svg xmlns="http://www.w3.org/2000/svg" style="display:none">' +
        '<symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></symbol>' +
        '<symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79"/></symbol>' +
        '<symbol id="i-compass" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/></symbol>' +
        '<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>' +
        '<symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 19V10M10 19V5M16 19v-6M2 19h20"/></symbol>' +
        '<symbol id="i-wallet" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M16 14h2"/></symbol>' +
        '<symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.2a3.5 3.5 0 0 1 0 6.6M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></symbol>' +
        '<symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4-3 7.5-7 9-4-1.5-7-5-7-9V6z"/><path d="M9 12l2 2 4-4"/></symbol>' +
        '<symbol id="i-file" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/></symbol>' +
        '<symbol id="i-logout" viewBox="0 0 24 24"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 8l-4 4 4 4M6 12h9"/></symbol>' +
        '<symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6z"/><path d="M10 19a2 2 0 0 0 4 0"/></symbol>' +
        '<symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>' +
        '<symbol id="i-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>' +
        '<symbol id="i-check" viewBox="0 0 24 24"><path d="M4 12.5l5 5L20 6.5"/></symbol>' +
        '<symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>' +
        '<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>' +
        '<symbol id="i-download" viewBox="0 0 24 24"><path d="M12 4v10M8 10l4 4 4-4M4 19h16"/></symbol>' +
        '<symbol id="i-edit" viewBox="0 0 24 24"><path d="M4 20h4L20 8a2.5 2.5 0 0 0-3.5-3.5L4 16z"/></symbol>' +
        '<symbol id="i-trash" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></symbol>' +
        '<symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.6"/></symbol>' +
        '<symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 4.6-7 9-7 9z"/></symbol>' +
        '<symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></symbol>' +
        '<symbol id="i-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></symbol>' +
        '<symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3l9 16H3z"/><path d="M12 9v5M12 17v.5"/></symbol>' +
        '<symbol id="i-book" viewBox="0 0 24 24"><path d="M4 5a2 2 0 0 1 2-2h6v17H6a2 2 0 0 0-2 2z"/><path d="M20 5a2 2 0 0 0-2-2h-6v17h6a2 2 0 0 1 2 2z"/></symbol>' +
        '<symbol id="i-drop" viewBox="0 0 24 24"><path d="M12 3s6 6.5 6 10a6 6 0 0 1-12 0c0-3.5 6-10 6-10z"/></symbol>' +
        '<symbol id="i-leaf" viewBox="0 0 24 24"><path d="M4 20c0-9 6-15 16-16 0 10-6 16-16 16z"/><path d="M9 15c2-4 5-6 8-7"/></symbol>' +
        '<symbol id="i-music" viewBox="0 0 24 24"><path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/></symbol>' +
        '<symbol id="i-briefcase" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 12h18"/></symbol>' +
        '<symbol id="i-cpu" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2"/><rect x="9.5" y="9.5" width="5" height="5"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/></symbol>' +
        '<symbol id="i-trophy" viewBox="0 0 24 24"><path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4v2a3 3 0 0 0 3 3M17 6h3v2a3 3 0 0 1-3 3M12 14v4M8 21h8M9 18h6"/></symbol>' +
        '<symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></symbol>' +
        '<symbol id="i-building" viewBox="0 0 24 24"><path d="M4 21V5l8-3 8 3v16"/><path d="M9 9h2M13 9h2M9 13h2M13 13h2M9 17h2M13 17h2M2 21h20"/></symbol>' +
        '<symbol id="i-paw" viewBox="0 0 24 24"><circle cx="7" cy="9" r="2"/><circle cx="12" cy="6" r="2"/><circle cx="17" cy="9" r="2"/><circle cx="4.5" cy="14" r="2"/><path d="M8 19c0-3 2-5 4-5s4 2 4 5c0 1.5-1.2 2-2.5 1.2L12 19l-1.5 1.2C9.2 21 8 20.5 8 19z"/></symbol>' +
        '<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></symbol>' +
        '<symbol id="i-upload" viewBox="0 0 24 24"><path d="M12 16V4M8 8l4-4 4 4M4 20h16"/></symbol>' +
        '<symbol id="i-send" viewBox="0 0 24 24"><path d="M21 3L10 14M21 3l-7 18-4-7-7-4z"/></symbol>' +
        '<symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></symbol>' +
        '<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>' +
        '</svg>';

    Apoia.icone = function (nome, classe) {
        return '<svg class="icon ' + (classe || '') + '" aria-hidden="true"><use href="#i-' + nome + '"></use></svg>';
    };

    /* ---------- 3. Tema claro / escuro ---------- */
    const TEMA_KEY = 'apoia-tema';

    Apoia.temaActual = function () {
        return $('html').attr('data-tema') === 'escuro' ? 'escuro' : 'claro';
    };

    Apoia.aplicarTema = function (tema, guardar) {
        const $html = $('html');
        if (tema === 'escuro') {
            $html.attr('data-tema', 'escuro').attr('data-bs-theme', 'dark');
        } else {
            $html.removeAttr('data-tema').removeAttr('data-bs-theme');
        }
        if (guardar !== false) {
            try { localStorage.setItem(TEMA_KEY, tema === 'escuro' ? 'escuro' : 'claro'); } catch (e) {}
        }
        const icone = tema === 'escuro' ? 'sun' : 'moon';
        $('[data-btn-tema]').html(Apoia.icone(icone));
        return tema;
    };

    (function () {
        let guardado = null;
        try { guardado = localStorage.getItem(TEMA_KEY); } catch (e) {}
        if (guardado) {
            Apoia.aplicarTema(guardado, false);
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            Apoia.aplicarTema('escuro', false);
        }
    })();

    /* ---------- 4. API JSON ---------- */
    function pedidoGetSimples(params) {
        return new Promise(function (resolve, reject) {
            $.ajax({
                url: Apoia.apiUrl,
                method: 'GET',
                data: params,
                dataType: 'json',
                cache: false,
            }).done(resolve).fail(function (xhr) {
                reject(xhr);
            });
        });
    }

    Apoia.renovarSessao = async function () {
        try {
            const res = await pedidoGetSimples({ object: 'auth', funcao: 'me' });
            if (res && res.ok && res.dados) {
                Apoia.csrf = res.dados.csrf || Apoia.csrf;
                Apoia.utilizador = res.dados.utilizador || null;
            }
        } catch (e) {}
        return Apoia.csrf;
    };

    Apoia.erro = function (mensagem, campos, status) {
        const e = new Error(mensagem || 'Ocorreu um erro.');
        e.mensagem = mensagem || 'Ocorreu um erro.';
        e.campos = campos || {};
        e.status = status || 0;
        return e;
    };

    Apoia.api = function (object, funcao, opcoes) {
        opcoes = opcoes || {};
        const metodo = (opcoes.metodo || 'GET').toUpperCase();
        const params = $.extend({ object: object, funcao: funcao }, opcoes.params || {});

        function executar() {
            return new Promise(function (resolve, reject) {
                const cfg = {
                    url: Apoia.apiUrl,
                    method: metodo,
                    dataType: 'json',
                    headers: {},
                };
                if (metodo === 'GET') {
                    cfg.data = params;
                    cfg.cache = false;
                } else {
                    /* object/funcao (e restantes parâmetros) seguem na query string;
                       o corpo do pedido leva apenas os dados do formulário. */
                    cfg.url = Apoia.apiUrl + '?' + $.param(params);
                    if (opcoes.formData) {
                        cfg.data = opcoes.formData;
                        cfg.processData = false;
                        cfg.contentType = false;
                    } else if (opcoes.json !== false) {
                        cfg.data = JSON.stringify(opcoes.dados || {});
                        cfg.contentType = 'application/json; charset=utf-8';
                    } else {
                        cfg.data = $.extend({}, opcoes.dados || {});
                    }
                    cfg.headers['X-CSRF-Token'] = Apoia.csrf || '';
                }

                $.ajax(cfg).done(function (res) {
                    if (res && res.ok) {
                        resolve(res.dados !== undefined ? res.dados : null);
                    } else {
                        reject(Apoia.erro(
                            (res && res.erro) ? res.erro : 'Resposta inesperada do servidor.',
                            (res && res.campos) ? res.campos : {},
                            200
                        ));
                    }
                }).fail(function (xhr) {
                    const res = xhr.responseJSON || {};
                    const msg = res.erro || (xhr.status === 0
                        ? 'Não foi possível ligar ao servidor. Verifique a ligação.'
                        : 'Não foi possível concluir o pedido (código ' + xhr.status + ').');
                    reject(Apoia.erro(msg, res.campos || {}, xhr.status));
                });
            });
        }

        return executar().catch(async function (erro) {
            /* Token CSRF expirado: renova e repete uma vez. */
            if (erro.status === 403 && !opcoes._retry && /pedido inválido|csrf/i.test(erro.mensagem || '')) {
                await Apoia.renovarSessao();
                return Apoia.api(object, funcao, $.extend({}, opcoes, { _retry: true }));
            }
            /* Sessão terminada: volta ao login. */
            if (erro.status === 401 && !opcoes._semRedireccionar && $('body').data('layout') !== 'auth') {
                Apoia.irLogin();
            }
            throw erro;
        });
    };

    Apoia.get = function (object, funcao, params) {
        return Apoia.api(object, funcao, { params: params || {} });
    };
    Apoia.post = function (object, funcao, dados, opcoes) {
        return Apoia.api(object, funcao, $.extend({ metodo: 'POST', dados: dados || {} }, opcoes || {}));
    };
    Apoia.postForm = function (object, funcao, formData, opcoes) {
        return Apoia.api(object, funcao, $.extend({ metodo: 'POST', formData: formData }, opcoes || {}));
    };

    /* ---------- 5. Sessão e redireccionamentos ---------- */
    Apoia.garantirSessao = function () {
        if (Apoia._promessaSessao) return Apoia._promessaSessao;
        Apoia._promessaSessao = pedidoGetSimples({ object: 'auth', funcao: 'me' }).then(function (res) {
            if (!res || !res.ok || !res.dados) {
                throw Apoia.erro('Não foi possível obter a sessão.');
            }
            Apoia.utilizador = res.dados.utilizador || null;
            Apoia.csrf = res.dados.csrf || '';
            $.ajaxSetup({ headers: { 'X-CSRF-Token': Apoia.csrf } });
            return res.dados;
        });
        return Apoia._promessaSessao;
    };

    Apoia.temFuncionalidade = function (nome) {
        const u = Apoia.utilizador;
        if (!u || !Array.isArray(u.funcionalidades)) return false;
        return u.funcionalidades.indexOf(String(nome)) !== -1;
    };

    Apoia.homePerfil = function (tipo) {
        const u = Apoia.utilizador || {};
        const perfil = tipo || u.tipo || '';
        if (perfil === 'administrador') {
            if (Apoia.temFuncionalidade('Validar campanhas')) return Apoia.appUrl('admin/pendentes.html');
            if (Apoia.temFuncionalidade('Gerir utilizadores')) return Apoia.appUrl('admin/utilizadores.html');
            if (Apoia.temFuncionalidade('Consultar relatórios')) return Apoia.appUrl('admin/relatorios.html');
            /* «Gerir perfis e funcionalidades» está sempre disponível ao administrador. */
            return Apoia.appUrl('admin/perfis.html');
        }
        if (perfil === 'criador') {
            if (Apoia.temFuncionalidade('Criar e gerir campanhas')) return Apoia.appUrl('painel.html');
            if (Apoia.temFuncionalidade('Submeter prestação de contas')) return Apoia.appUrl('prestacao-contas.html');
            if (Apoia.temFuncionalidade('Consultar doações e recibos')) return Apoia.appUrl('minhas-doacoes.html');
            return Apoia.appUrl('index.html');
        }
        if (perfil === 'apoiador') {
            if (Apoia.temFuncionalidade('Consultar doações e recibos')) return Apoia.appUrl('minhas-doacoes.html');
            return Apoia.appUrl('index.html');
        }
        return Apoia.appUrl('index.html');
    };

    Apoia.irPara = function (url, mensagem, tipo) {
        if (mensagem) {
            try {
                sessionStorage.setItem('apoia-flash', JSON.stringify({ mensagem: mensagem, tipo: tipo || 'success' }));
            } catch (e) {}
        }
        let destino = String(url || '');
        /* Caminhos relativos são relativos a frontend/ (ex.: painel.html, admin/pendentes.html). */
        if (destino && !/^[a-z][a-z0-9+.-]*:/i.test(destino) && destino.charAt(0) !== '/' && destino.charAt(0) !== '#') {
            destino = Apoia.appUrl(destino);
        }
        window.location.href = destino;
    };

    Apoia.irLogin = function () {
        const base = new URL('frontend/', Apoia.raiz);
        const urlActual = new URL(window.location.href);
        let pagina = urlActual.pathname.indexOf(base.pathname) === 0
            ? urlActual.pathname.slice(base.pathname.length)
            : 'index.html';
        if (!pagina) pagina = 'index.html';
        const destino = pagina + urlActual.search;
        const temNext = pagina === 'entrar.html' || pagina === 'registo.html';
        window.location.href = Apoia.appUrl('entrar.html') + (temNext ? '' : '?next=' + encodeURIComponent(destino));
    };

    Apoia.consumirFlash = function ($destino) {
        let bruto = null;
        try { bruto = sessionStorage.getItem('apoia-flash'); } catch (e) {}
        if (!bruto) return;
        try { sessionStorage.removeItem('apoia-flash'); } catch (e) {}
        let flash;
        try { flash = JSON.parse(bruto); } catch (e) { return; }
        if (!flash || !flash.mensagem) return;

        const mapa = { success: 'success', danger: 'danger', erro: 'danger', error: 'danger', warning: 'warning', info: 'info' };
        const tipo = mapa[flash.tipo] || 'info';
        const icone = tipo === 'success' ? 'check' : tipo === 'danger' ? 'alert' : tipo === 'warning' ? 'alert' : 'bell';
        const $alerta = $(
            '<div class="alert alert-' + tipo + '" role="alert">' +
            Apoia.icone(icone) +
            '<div>' + Apoia.esc(flash.mensagem) + '</div>' +
            '</div>'
        );
        if ($destino && $destino.length) {
            $destino.prepend($alerta);
        } else {
            const $main = $('main.page').first();
            const $auth = $('.auth-card').first();
            if ($main.length) {
                const $cabeca = $main.children('.page-head').first();
                if ($cabeca.length) $cabeca.after($alerta);
                else $main.prepend($alerta);
            } else if ($auth.length) {
                const $h1 = $auth.find('h1').first();
                if ($h1.length) $h1.before($alerta);
                else $auth.prepend($alerta);
            } else {
                const $zona = $('body > header.site-header').nextAll().find('.container').first();
                if ($zona.length) $zona.prepend($alerta);
                else $('body').prepend($alerta);
            }
        }
        setTimeout(function () { $alerta.fadeOut(400, function () { $alerta.remove(); }); }, 9000);
    };

    /* Resumo curto de um texto (para listas e cartões). */
    Apoia.resumir = function (texto, limite) {
        const limpo = String(texto === null || texto === undefined ? '' : texto).replace(/\s+/g, ' ').trim();
        const max = limite || 120;
        if (limpo.length <= max) return limpo;
        return limpo.substring(0, max - 1).replace(/\s+$/, '') + '…';
    };

    /* Confirmação com modal Bootstrap 5. Devolve Promise<boolean>. */
    Apoia.confirmar = function (mensagem, titulo, textoBotao) {
        return new Promise(function (resolve) {
            if (!window.bootstrap || !bootstrap.Modal) {
                resolve(window.confirm(mensagem));
                return;
            }
            const id = 'modal-confirmar-' + Date.now();
            const $modal = $(
                '<div class="modal fade" id="' + id + '" tabindex="-1" aria-hidden="true">' +
                    '<div class="modal-dialog modal-dialog-centered">' +
                        '<div class="modal-content">' +
                            '<div class="modal-header">' +
                                '<h3 class="modal-title">' + Apoia.esc(titulo || 'Confirmar') + '</h3>' +
                                '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>' +
                            '</div>' +
                            '<div class="modal-body"><p class="mb-0">' + Apoia.esc(mensagem) + '</p></div>' +
                            '<div class="modal-footer">' +
                                '<button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancelar</button>' +
                                '<button type="button" class="btn btn-danger" data-confirmar-sim>' + Apoia.esc(textoBotao || 'Confirmar') + '</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
            let decidido = false;
            $modal.on('click', '[data-confirmar-sim]', function () {
                decidido = true;
                instancia.hide();
            });
            $modal.on('hidden.bs.modal', function () {
                $modal.remove();
                resolve(decidido);
            });
            $('body').append($modal);
            const instancia = bootstrap.Modal.getOrCreateInstance($modal[0]);
            instancia.show();
        });
    };

    Apoia.sair = async function () {
        try {
            await Apoia.post('auth', 'sair', {});
        } catch (e) {
            /* Mesmo que o pedido falhe, volta ao início. */
        }
        Apoia.utilizador = null;
        Apoia.irPara('index.html', 'Sessão terminada com sucesso.');
    };

    Apoia.actualizarInterfaceUtilizador = function () {
        const u = Apoia.utilizador;
        if (!u) return;
        $('[data-nome-utilizador]').text(u.nome);
        $('[data-email-utilizador]').text(u.email);
        $('[data-avatar-utilizador]').text(u.iniciais);
        $('[data-iniciais-utilizador]').text(u.iniciais);
    };

    Apoia.perfilActual = function () {
        return (Apoia.utilizador && Apoia.utilizador.tipo) ? Apoia.utilizador.tipo : 'visitante';
    };

    /* Mostra apenas os elementos cujo atributo data-perfis inclui o perfil actual. */
    Apoia.aplicarElementosPorPerfil = function () {
        const perfil = Apoia.perfilActual();
        $('[data-perfis]').each(function () {
            const permitidos = String($(this).attr('data-perfis') || '')
                .split(',')
                .map(function (p) { return $.trim(p); })
                .filter(Boolean);
            $(this).toggleClass('hide', permitidos.indexOf(perfil) === -1);
        });
        $('[data-funcionalidade]').not('body').each(function () {
            const nomes = String($(this).attr('data-funcionalidade') || '')
                .split(',')
                .map(function (n) { return $.trim(n); })
                .filter(Boolean);
            const permitido = nomes.length === 0 || nomes.some(function (n) {
                return Apoia.temFuncionalidade(n);
            });
            $(this).toggleClass('hide', !permitido);
        });
    };

    /* ---------- 6. Toasts e modais ---------- */
    Apoia.toast = function (mensagem, tipo, titulo) {
        let $wrap = $('.apoia-toast-wrap');
        if (!$wrap.length) $wrap = $('<div class="apoia-toast-wrap"></div>').appendTo('body');
        const t = tipo === 'success' ? 'success' : (tipo === 'error' || tipo === 'danger') ? 'error' : tipo === 'warning' ? 'warning' : '';
        const icone = t === 'success' ? 'check' : (t === 'error' || t === 'warning') ? 'alert' : 'bell';
        const tituloFinal = titulo || (t === 'success' ? 'Sucesso' : t === 'error' ? 'Erro' : t === 'warning' ? 'Aviso' : 'Informação');
        const $t = $(
            '<div class="apoia-toast ' + t + '" role="status">' +
            Apoia.icone(icone) +
            '<div><b>' + Apoia.esc(tituloFinal) + '</b>' + Apoia.esc(mensagem) + '</div>' +
            '<button class="fechar" type="button" aria-label="Fechar">&times;</button>' +
            '</div>'
        ).appendTo($wrap);
        $t.find('.fechar').on('click', function () {
            $t.fadeOut(150, function () { $t.remove(); });
        });
        setTimeout(function () {
            $t.fadeOut(300, function () { $t.remove(); });
        }, 5500);
    };

    Apoia.modal = function (seletor) {
        const el = document.querySelector(seletor);
        if (!el || !window.bootstrap || !bootstrap.Modal) return null;
        return bootstrap.Modal.getOrCreateInstance(el);
    };
    Apoia.abrirModal = function (seletor) {
        const m = Apoia.modal(seletor);
        if (m) m.show();
    };
    Apoia.fecharModal = function (seletor) {
        const el = document.querySelector(seletor);
        if (!el || !window.bootstrap || !bootstrap.Modal) return;
        const m = bootstrap.Modal.getInstance(el);
        if (m) m.hide();
    };

    /* ---------- 7. Badges, ícones de categoria e cartões ---------- */
    Apoia.nomeEstado = function (estado) {
        const e = String(estado || '');
        return e ? e.charAt(0).toUpperCase() + e.slice(1) : '—';
    };

    Apoia.badgeEstado = function (estado) {
        const mapa = {
            aprovada: ['badge-success', 'Aprovada'],
            pendente: ['badge-warning', 'Pendente'],
            rejeitada: ['badge-danger', 'Rejeitada'],
            suspensa: ['badge-danger', 'Suspensa'],
            encerrada: ['badge-dark', 'Encerrada'],
            activo: ['badge-success', 'Activo'],
            bloqueado: ['badge-danger', 'Bloqueado'],
            confirmada: ['badge-success', 'Confirmada'],
            pagamento: ['badge-success', 'Pago'],
            pago: ['badge-success', 'Pago'],
            falhada: ['badge-danger', 'Falhada'],
            falhado: ['badge-danger', 'Falhado'],
            cancelado: ['badge-dark', 'Cancelado'],
            cancelada: ['badge-dark', 'Cancelada'],
            reembolsada: ['badge-dark', 'Reembolsada'],
        };
        const par = mapa[estado] || ['badge-dark', Apoia.nomeEstado(estado)];
        return '<span class="badge ' + par[0] + '"><span class="dot"></span>' + Apoia.esc(par[1]) + '</span>';
    };

    Apoia.categoriaIcone = function (nome) {
        const mapa = {
            'saúde': 'heart', 'saude': 'heart',
            'educação': 'book', 'educacao': 'book',
            'água': 'drop', 'agua': 'drop',
            'emergência': 'alert', 'emergencia': 'alert',
            'ambiente': 'leaf', 'cultura': 'music', 'emprego': 'briefcase', 'tecnologia': 'cpu',
            'desporto': 'trophy',
            'habitação': 'home', 'habitacao': 'home',
            'agricultura': 'leaf',
            'solidariedade social': 'heart',
            'infraestruturas comunitárias': 'building', 'infraestruturas comunitarias': 'building',
            'protecção animal': 'paw', 'proteccao animal': 'paw',
            'proteção animal': 'paw', 'protecao animal': 'paw',
        };
        const chave = String(nome || '').trim().toLowerCase();
        return mapa[chave] || 'target';
    };

    Apoia.cartaoCampanha = function (c, opcoes) {
        opcoes = opcoes || {};
        const cat = c.categoria && c.categoria.nome ? c.categoria.nome : 'Campanha';
        const catIcone = Apoia.categoriaIcone(cat);
        const thumb = c.thumb || 1;
        const foto = c.foto ? Apoia.url(c.foto) : null;
        const classeThumb = 'campaign-thumb thumb-' + thumb + (foto ? ' tem-foto' : '');
        const estilo = foto ? ' style="background-image:url(\'' + Apoia.esc(foto) + '\')"' : '';
        const criador = c.criador && c.criador.nome ? c.criador.nome : 'Criador';
        const link = Apoia.appUrl('campanha.html?id=' + encodeURIComponent(c.id));

        let tags = '<span class="badge badge-glass">' + Apoia.icone(catIcone) + Apoia.esc(cat) + '</span>';
        if (opcoes.destaque) tags += '<span class="badge badge-glass">' + Apoia.icone('heart') + 'Destaque</span>';
        if (opcoes.mostrarEstado) tags += '<span class="badge badge-glass">' + Apoia.esc(Apoia.nomeEstado(c.estado)) + '</span>';

        return (
            '<article class="campaign-card">' +
                '<a class="' + classeThumb + '"' + estilo + ' href="' + link + '" aria-label="' + Apoia.esc(c.titulo) + '">' +
                    '<div class="cover-tags">' + tags + '</div>' +
                '</a>' +
                '<div class="campaign-body">' +
                    '<h3><a href="' + link + '">' + Apoia.esc(c.titulo) + '</a></h3>' +
                    '<p class="desc">' + Apoia.esc(c.resumo) + '</p>' +
                    '<div class="campaign-meta">' +
                        '<span class="flex gap-4">' + Apoia.icone('user') + Apoia.esc(criador) + '</span>' +
                        (c.provincia ? '<span class="flex gap-4">' + Apoia.icone('compass') + Apoia.esc(c.provincia) + '</span>' : '') +
                    '</div>' +
                    '<div class="campaign-footer">' +
                        '<div class="progress-row"><span><b>' + Apoia.mt(c.valorArrecadado) + '</b> de ' + Apoia.mt(c.metaFinanceira) + '</span><b>' + (c.percentagem || 0) + '%</b></div>' +
                        '<div class="progress thin"><span style="width:' + (c.percentagem || 0) + '%"></span></div>' +
                        '<div class="campaign-meta mt-8">' +
                            '<span>' + Apoia.icone('users') + ' ' + Apoia.numero(c.apoiadores) + ' apoiadores</span>' +
                            '<span class="text-muted">•</span>' +
                            '<span>' + Apoia.icone('clock') + ' ' + Apoia.esc(c.prazo) + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</article>'
        );
    };

    Apoia.provincias = [
        'Maputo Cidade', 'Maputo Província', 'Gaza', 'Inhambane', 'Sofala',
        'Manica', 'Tete', 'Zambézia', 'Nampula', 'Cabo Delgado', 'Niassa',
    ];

    Apoia.preencherProvincias = function ($select, seleccionada) {
        const opcoes = ['<option value="">Selecione…</option>'];
        Apoia.provincias.forEach(function (p) {
            opcoes.push('<option value="' + Apoia.esc(p) + '"' + (p === seleccionada ? ' selected' : '') + '>' + Apoia.esc(p) + '</option>');
        });
        $select.html(opcoes.join(''));
    };

    Apoia.preencherCategorias = function ($select, categorias, seleccionada) {
        const lista = Array.isArray(categorias) ? categorias : [];
        const opcoes = ['<option value="">Selecione…</option>'];
        lista.forEach(function (c) {
            opcoes.push('<option value="' + Number(c.id) + '"' + (String(c.id) === String(seleccionada) ? ' selected' : '') + '>' + Apoia.esc(c.nome) + '</option>');
        });
        $select.data('categorias', lista).html(opcoes.join(''));
    };

    Apoia.documentosCategoriaHtml = function (categoria, titulo) {
        if (!categoria) return '';
        const docs = Array.isArray(categoria.documentos) ? categoria.documentos : [];
        if (docs.length === 0) return '';
        const cabecalho = titulo || ('Documentos de suporte importantes — ' + (categoria.nome || 'Categoria'));
        return (
            '<div class="alert alert-info">' +
                Apoia.icone('file') +
                '<div>' +
                    '<b>' + Apoia.esc(cabecalho) + '</b>' +
                    '<ul class="text-sm" style="margin:6px 0 0;padding-left:18px">' +
                        docs.map(function (d) {
                            return '<li>' + Apoia.esc(d) + '</li>';
                        }).join('') +
                    '</ul>' +
                '</div>' +
            '</div>'
        );
    };

    /* ---------- 8. Validação em JavaScript ---------- */
    Apoia.normalizarConteudo = function (texto) {
        return String(texto || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();
    };

    Apoia.palavrasConteudo = function (texto) {
        const normalizado = Apoia.normalizarConteudo(texto);
        return normalizado ? normalizado.split(/\s+/) : [];
    };

    Apoia.palavraConteudoPlausivel = function (palavra) {
        if (['a', 'e', 'o', 'mt', 'mzn'].indexOf(palavra) !== -1) return true;
        if (/^\d+$/.test(palavra) || palavra.length < 2) return false;
        if (!/[aeiou]/.test(palavra)) return false;
        if (/([a-z])\1{2,}/.test(palavra)) return false;
        if (/[bcdfghjklmnpqrstvwxyz]{5,}/.test(palavra)) return false;
        return true;
    };

    Apoia.textoSignificativo = function (texto, minPalavras) {
        const palavras = Apoia.palavrasConteudo(texto);
        const comLetras = palavras.filter(function (p) { return !/^\d+$/.test(p); });
        if (comLetras.length === 0) return false;
        const validas = comLetras.filter(Apoia.palavraConteudoPlausivel);
        const minimo = Math.max(Number(minPalavras) || 1, Math.ceil(comLetras.length * 0.7));
        return validas.length >= minimo;
    };

    Apoia.categoriaCorrespondeConteudo = function (categoria, titulo, descricao) {
        const chaves = categoria && Array.isArray(categoria.palavrasChave) ? categoria.palavrasChave : [];
        const tokensTitulo = Apoia.palavrasConteudo(titulo);
        const tokensDescricao = Apoia.palavrasConteudo(descricao);
        const todos = tokensTitulo.concat(tokensDescricao);

        function mencionaRaiz(raiz) {
            if (!raiz.length) return false;
            for (let i = 0; i <= todos.length - raiz.length; i++) {
                let compativel = true;
                for (let j = 0; j < raiz.length; j++) {
                    if (todos[i + j].indexOf(raiz[j]) !== 0) {
                        compativel = false;
                        break;
                    }
                }
                if (compativel) return true;
            }
            return false;
        }

        for (let i = 0; i < chaves.length; i++) {
            if (mencionaRaiz(Apoia.palavrasConteudo(chaves[i]))) return true;
        }

        return chaves.length === 0;
    };

    Apoia.validarEmail = function (v) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v || '').trim());
    };

    Apoia.limparErros = function ($form) {
        $form.find('.campo-erro, .form-erro').remove();
        $form.find('.campo-invalido').removeClass('campo-invalido');
    };

    function fieldDoCampo($campo) {
        const $field = $campo.closest('.field');
        return $field.length ? $field : null;
    }

    Apoia.mostrarErros = function ($form, erros, mensagemGeral) {
        Apoia.limparErros($form);
        erros = erros || {};
        let primeiro = null;
        let total = 0;

        Object.keys(erros).forEach(function (campo) {
            const msg = erros[campo];
            if (!msg || campo === '_geral') return;
            const $campo = $form.find('[name="' + campo + '"]').first();
            if (!$campo.length) return;
            $campo.addClass('campo-invalido');
            const $field = fieldDoCampo($campo);
            const $erro = $('<div class="campo-erro"></div>').text(msg);
            if ($field) $field.append($erro);
            else $campo.after($erro);
            if (!primeiro) primeiro = $campo;
            total++;
        });

        const geral = mensagemGeral || erros._geral || (total > 0 ? 'Corrija os campos assinalados antes de continuar.' : '');
        if (geral) {
            const $alerta = $(
                '<div class="alert alert-danger form-erro" role="alert">' +
                Apoia.icone('alert') +
                '<div>' + Apoia.esc(geral) + '</div>' +
                '</div>'
            );
            const $corpo = $form.find('.modal-body').first();
            if ($corpo.length) $corpo.prepend($alerta);
            else $form.prepend($alerta);
        }

        if (primeiro) {
            const el = primeiro.get(0);
            try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); }
            if (el.scrollIntoView) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
        return total > 0 || !!geral;
    };

    /* Regras: { campo, obrigatorio, email, min, max, minLen, maxLen, dataFutura, msg, msgObrigatorio, validar } */
    Apoia.validar = function ($form, regras) {
        const erros = {};
        (regras || []).forEach(function (r) {
            if (erros[r.campo]) return;
            const $campo = $form.find('[name="' + r.campo + '"]').first();
            if (!$campo.length) return;
            const valor = r.checkbox ? $campo.is(':checked') : String($campo.val() === null ? '' : $campo.val()).trim();

            if (r.obrigatorio) {
                const vazio = r.checkbox ? !valor : valor === '';
                if (vazio) {
                    erros[r.campo] = r.msgObrigatorio || r.msg || 'Este campo é obrigatório.';
                    return;
                }
            }
            if (r.checkbox || valor === '') return;

            if (r.email && !Apoia.validarEmail(valor)) {
                erros[r.campo] = r.msg || 'Indique um e-mail válido.';
                return;
            }
            if (r.min !== undefined && Number(valor) < Number(r.min)) {
                erros[r.campo] = r.msg || ('O valor mínimo é ' + r.min + '.');
                return;
            }
            if (r.max !== undefined && Number(valor) > Number(r.max)) {
                erros[r.campo] = r.msg || ('O valor máximo é ' + r.max + '.');
                return;
            }
            if (r.minLen !== undefined && valor.length < r.minLen) {
                erros[r.campo] = r.msg || ('Use pelo menos ' + r.minLen + ' caracteres.');
                return;
            }
            if (r.maxLen !== undefined && valor.length > r.maxLen) {
                erros[r.campo] = r.msg || ('Use no máximo ' + r.maxLen + ' caracteres.');
                return;
            }
            if (r.dataFutura && valor <= Apoia.hoje()) {
                erros[r.campo] = r.msg || 'Escolha uma data futura.';
                return;
            }
            if (typeof r.validar === 'function') {
                const msg = r.validar(valor, $form);
                if (msg) erros[r.campo] = msg;
            }
        });
        return erros;
    };

    Apoia.temErros = function (erros) {
        return !!erros && Object.keys(erros).length > 0;
    };

    Apoia.mostrarErroApi = function ($form, erro) {
        const msg = erro && erro.mensagem ? erro.mensagem : 'Não foi possível concluir a operação.';
        const campos = erro && erro.campos ? erro.campos : {};
        if ($form && $form.length) {
            Apoia.mostrarErros($form, campos, msg);
        } else {
            Apoia.toast(msg, 'error');
        }
    };

    Apoia.botaoOcupado = function ($btn, ocupado, textoOcupado) {
        if (!$btn || !$btn.length) return;
        if (ocupado) {
            if (!$btn.data('texto-original')) $btn.data('texto-original', $btn.html());
            $btn.prop('disabled', true).html(textoOcupado || 'A processar…');
        } else {
            $btn.prop('disabled', false);
            const original = $btn.data('texto-original');
            if (original) $btn.html(original);
        }
    };

    /* ---------- 9. Uploads com pré-visualização ---------- */
    Apoia.configurarFoto = function (opcoes) {
        const $zona = $(opcoes.zona);
        const $input = $(opcoes.input);
        if (!$zona.length || !$input.length) return;

        const $mini = $(opcoes.mini || '#foto-miniatura');
        const $nome = $(opcoes.nome || '#foto-nome');
        const $remover = $(opcoes.remover || '#foto-remover');
        const $preview = $(opcoes.preview || '#preview-foto');
        const fotoAtual = opcoes.fotoInicial || null;
        const max = opcoes.max || 5 * 1024 * 1024;
        const tipos = ['image/jpeg', 'image/png', 'image/webp'];
        const extensoes = ['jpg', 'jpeg', 'png', 'webp'];
        let urlObjecto = null;

        function limparUrl() {
            if (urlObjecto) {
                URL.revokeObjectURL(urlObjecto);
                urlObjecto = null;
            }
        }

        function aplicarPreview(url) {
            if (!$preview.length) return;
            if (url) {
                $preview.addClass('tem-foto').css('background-image', 'url("' + url.replace(/"/g, '\\"') + '")');
            } else {
                $preview.removeClass('tem-foto').css('background-image', '');
            }
        }

        function limpar() {
            limparUrl();
            $input.val('');
            $mini.hide().attr('src', '');
            $nome.text(fotoAtual ? 'Já existe uma foto guardada.' : '');
            $remover.addClass('oculto');
            $preview.removeClass('tem-foto');
            aplicarPreview(fotoAtual);
        }

        function mostrar() {
            const f = $input[0].files[0];
            if (!f) { limpar(); return; }
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            if (tipos.indexOf(f.type) === -1 && extensoes.indexOf(ext) === -1) {
                Apoia.toast('A foto deve ser JPG, PNG ou WebP.', 'error');
                limpar();
                return;
            }
            if (f.size > max) {
                Apoia.toast('A foto deve ter no máximo 5 MB.', 'error');
                limpar();
                return;
            }
            limparUrl();
            urlObjecto = URL.createObjectURL(f);
            $mini.attr('src', urlObjecto).show();
            $nome.text(f.name);
            $remover.removeClass('oculto');
            aplicarPreview(urlObjecto);
        }

        $input.on('click', function (e) { e.stopPropagation(); });
        $zona.on('click', function () { $input[0].click(); });
        $input.on('change', mostrar);
        $zona
            .on('dragenter dragover', function (e) { e.preventDefault(); $zona.addClass('is-over'); })
            .on('dragleave', function () { $zona.removeClass('is-over'); })
            .on('drop', function (e) {
                e.preventDefault();
                $zona.removeClass('is-over');
                const f = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files[0];
                if (!f) return;
                const dt = new DataTransfer();
                dt.items.add(f);
                $input[0].files = dt.files;
                mostrar();
            });
        $remover.on('click', function (e) { e.stopPropagation(); limpar(); });

        if (opcoes.form) {
            $(opcoes.form).on('reset', function () { setTimeout(limpar, 0); });
        }

        if (fotoAtual) {
            $preview.addClass('tem-foto').css('background-image', 'url("' + fotoAtual.replace(/"/g, '\\"') + '")');
            $nome.text('Já existe uma foto guardada.');
        }
    };

    Apoia.configurarFicheiros = function (opcoes) {
        const $zona = $(opcoes.zona);
        const $input = $(opcoes.input);
        const $lista = $(opcoes.lista || '#lista-ficheiros');
        if (!$zona.length || !$input.length) return;

        const max = opcoes.max || 10 * 1024 * 1024;
        const extensoes = ['pdf', 'jpg', 'jpeg', 'png'];
        let seleccionados = [];

        function guardarEstado() {
            $input.data('ficheirosSeleccionados', seleccionados.slice());
        }

        function notificar() {
            guardarEstado();
            $input.trigger('ficheirosAtualizados', [seleccionados.length]);
        }

        function chaveFicheiro(f) {
            return [f.name, f.size, f.lastModified || 0].join('|');
        }

        function sincronizarInput() {
            try {
                const dt = new DataTransfer();
                seleccionados.forEach(function (f) { dt.items.add(f); });
                $input[0].files = dt.files;
            } catch (e) {
                /* Navegadores sem DataTransfer mantêm apenas a selecção nativa. */
            }
            if (seleccionados.length === 0) {
                $input[0].value = '';
            }
        }

        function mostrar() {
            $lista.empty();
            seleccionados.forEach(function (f, indice) {
                const ext = (f.name.split('.').pop() || '').toLowerCase();
                const valido = extensoes.indexOf(ext) !== -1 && f.size <= max;
                let motivo = '';
                if (extensoes.indexOf(ext) === -1) motivo = ' (formato não permitido)';
                else if (f.size > max) motivo = ' (acima de 10 MB)';
                const $b = $('<span class="badge file-chip"></span>')
                    .addClass(valido ? 'badge-primary' : 'badge-danger')
                    .html(Apoia.icone('file') + ' <span>' + Apoia.esc(f.name + motivo) + '</span>');
                $('<button type="button" class="file-remove" aria-label="Remover ficheiro">&times;</button>')
                    .on('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        seleccionados.splice(indice, 1);
                        sincronizarInput();
                        mostrar();
                        notificar();
                    })
                    .appendTo($b);
                $lista.append($b);
            });
        }

        function adicionar(novos) {
            const existentes = {};
            seleccionados.forEach(function (f) { existentes[chaveFicheiro(f)] = true; });
            Array.from(novos || []).forEach(function (f) {
                const k = chaveFicheiro(f);
                if (!existentes[k]) {
                    existentes[k] = true;
                    seleccionados.push(f);
                }
            });
            sincronizarInput();
            mostrar();
            notificar();
        }

        guardarEstado();
        $input.on('click', function (e) { e.stopPropagation(); });
        $zona.on('click', function () { $input[0].click(); });
        $input.on('change', function () {
            adicionar(Array.from($input[0].files || []));
        });
        $zona
            .on('dragenter dragover', function (e) { e.preventDefault(); $zona.addClass('is-over'); })
            .on('dragleave', function () { $zona.removeClass('is-over'); })
            .on('drop', function (e) {
                e.preventDefault();
                $zona.removeClass('is-over');
                const ficheiros = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
                if (!ficheiros || !ficheiros.length) return;
                adicionar(ficheiros);
            });

        if (opcoes.form) {
            $(opcoes.form).on('reset', function () {
                setTimeout(function () {
                    seleccionados = [];
                    sincronizarInput();
                    $lista.empty();
                    notificar();
                }, 0);
            });
        }
    };

    Apoia.ficheirosSeleccionados = function (seletor) {
        const $el = $(seletor);
        if (!$el.length) return [];
        const guardados = $el.data('ficheirosSeleccionados');
        if (Array.isArray(guardados)) return guardados.slice();
        const el = $el[0];
        return el && el.files ? Array.from(el.files) : [];
    };

    /* ---------- 10. Layout injectado ---------- */
    function htmlHeaderPublico() {
        const u = Apoia.utilizador;
        const pagina = $('body').data('page') || '';
        const activoExplorar = pagina === 'explorar' ? ' is-active' : '';
        const podeCriar = !u || (u.tipo === 'criador' && Apoia.temFuncionalidade('Criar e gerir campanhas'));
        const admin = u && u.tipo === 'administrador';
        const marca =
            '<a class="brand" href="' + Apoia.appUrl('index.html') + '">' +
            '<span class="brand-mark">A</span>' +
            '<span>Apoia<small>Financiamento Colectivo</small></span>' +
            '</a>';

        let acoes = '';
        if (!u) {
            acoes =
                '<a class="btn btn-outline" href="' + Apoia.appUrl('entrar.html') + '">Entrar</a>' +
                '<a class="btn btn-primary" href="' + Apoia.appUrl('registo.html') + '">Criar conta</a>';
        } else {
            const nome = u.nome.split(/\s+/)[0];
            acoes =
                '<a class="btn btn-outline" href="' + Apoia.homePerfil(u.tipo) + '">' + Apoia.esc(nome) + '</a>' +
                '<button class="btn btn-ghost btn-icon" type="button" data-sair title="Terminar sessão" aria-label="Terminar sessão">' + Apoia.icone('logout') + '</button>';
        }

        return (
            '<header class="site-header">' +
            '<div class="container header-inner">' +
                '<button class="nav-toggle" type="button" aria-label="Abrir menu" aria-expanded="false">' + Apoia.icone('menu') + '</button>' +
                marca +
                '<nav class="site-nav">' +
                    '<a class="' + activoExplorar.trim() + '" href="' + Apoia.appUrl('explorar.html') + '">Explorar campanhas</a>' +
                    '<a href="' + Apoia.appUrl('index.html#como-funciona') + '">Como funciona</a>' +
                    (podeCriar ? '<a href="' + Apoia.appUrl('nova-campanha.html') + '">Criar campanha</a>' : '') +
                    (admin ? '<a href="' + Apoia.appUrl('admin/pendentes.html') + '">Administração</a>' : '') +
                '</nav>' +
                '<div class="header-actions">' +
                    '<button class="btn btn-outline btn-icon" type="button" data-btn-tema id="btn-tema" aria-label="Alternar tema claro/escuro">' + Apoia.icone(Apoia.temaActual() === 'escuro' ? 'sun' : 'moon') + '</button>' +
                    acoes +
                '</div>' +
            '</div>' +
            '</header>'
        );
    }

    function htmlFooterPublico() {
        const u = Apoia.utilizador;
        const podeCriar = !u || (u.tipo === 'criador' && Apoia.temFuncionalidade('Criar e gerir campanhas'));
        const admin = u && u.tipo === 'administrador';
        const apoiador = u && u.tipo === 'apoiador';
        const temDoacoes = u && Apoia.temFuncionalidade('Consultar doações e recibos');
        let linksAdmin = '';
        if (admin) {
            if (Apoia.temFuncionalidade('Validar campanhas')) {
                linksAdmin += '<a href="' + Apoia.appUrl('admin/pendentes.html') + '">Campanhas pendentes</a>' +
                    '<a href="' + Apoia.appUrl('admin/publicadas.html') + '">Campanhas publicadas</a>';
            }
            if (Apoia.temFuncionalidade('Gerir utilizadores')) {
                linksAdmin += '<a href="' + Apoia.appUrl('admin/utilizadores.html') + '">Utilizadores</a>';
            }
            linksAdmin += '<a href="' + Apoia.appUrl('admin/perfis.html') + '">Perfis</a>';
            if (Apoia.temFuncionalidade('Consultar relatórios')) {
                linksAdmin += '<a href="' + Apoia.appUrl('admin/relatorios.html') + '">Relatórios</a>';
            }
        }
        return (
            '<footer class="site-footer">' +
            '<div class="container">' +
                '<div class="footer-grid">' +
                    '<div>' +
                        '<div class="footer-brand"><span class="brand-mark">A</span> Apoia</div>' +
                        '<p style="color:#9ec9c3;font-size:.88rem;max-width:22rem">Plataforma de financiamento colectivo desenvolvida como projecto integrado do curso CV5 — Técnico de Programação de Aplicações Web.</p>' +
                    '</div>' +
                    '<div>' +
                        '<h4>Plataforma</h4>' +
                        '<a href="' + Apoia.appUrl('explorar.html') + '">Explorar campanhas</a>' +
                        (podeCriar ? '<a href="' + Apoia.appUrl('nova-campanha.html') + '">Criar campanha</a>' : '') +
                        (!u ? '<a href="' + Apoia.appUrl('registo.html') + '">Criar conta</a>' : '') +
                    '</div>' +
                    '<div>' +
                        '<h4>' + (apoiador || !u ? 'Apoiador' : 'Conta') + '</h4>' +
                        '<a href="' + Apoia.appUrl('explorar.html') + '">Descobrir campanhas</a>' +
                        (!u
                            ? '<a href="' + Apoia.appUrl('entrar.html') + '">Entrar</a>'
                            : (temDoacoes ? '<a href="' + Apoia.appUrl('minhas-doacoes.html') + '">As minhas doações</a>' : '') +
                              '<a href="' + Apoia.appUrl('perfil.html') + '">Perfil</a>') +
                    '</div>' +
                    (admin || !u
                        ? '<div>' +
                            '<h4>Administração</h4>' +
                            (admin
                                ? linksAdmin
                                : '<a href="' + Apoia.appUrl('entrar.html') + '">Área reservada</a>') +
                          '</div>'
                        : '') +
                '</div>' +
                '<div class="footer-bottom">' +
                    '<span>© 2026 Apoia — Plataforma de financiamento colectivo.</span>' +
                    '<span>Maputo, Moçambique</span>' +
                '</div>' +
            '</div>' +
            '</footer>'
        );
    }

    function htmlSidebar(u, activo) {
        const perfil = u.tipo;
        const ehAdmin = perfil === 'administrador';
        const ehCriador = perfil === 'criador';
        const ehApoiador = perfil === 'apoiador';
        const subtitulo = ehAdmin ? 'Administração' : (ehCriador ? 'Painel do criador' : 'Área do apoiador');

        function item(chave, href, icone, texto) {
            return '<a class="side-link' + (chave === activo ? ' is-active' : '') + '" href="' + href + '">' +
                Apoia.icone(icone) + ' ' + Apoia.esc(texto) + '</a>';
        }
        function tem(nome) { return Apoia.temFuncionalidade(nome); }

        const temValidar = tem('Validar campanhas');
        const temUtilizadores = tem('Gerir utilizadores');
        const temRelatorios = tem('Consultar relatórios');
        const temCampanhas = tem('Criar e gerir campanhas');
        const temPrestacao = tem('Submeter prestação de contas');
        const temDoacoes = tem('Consultar doações e recibos');
        const temExplorar = tem('Explorar campanhas');

        let principal = '';
        if (ehAdmin && temValidar) {
            principal =
                item('pendentes', Apoia.appUrl('admin/pendentes.html'), 'shield', 'Campanhas pendentes') +
                item('publicadas', Apoia.appUrl('admin/publicadas.html'), 'eye', 'Campanhas publicadas');
        } else if (ehCriador && temCampanhas) {
            principal = item('painel', Apoia.appUrl('painel.html'), 'chart', 'Painel');
        } else if (ehApoiador && temDoacoes) {
            principal = item('doacoes', Apoia.appUrl('minhas-doacoes.html'), 'wallet', 'As minhas doações');
        }
        if (temExplorar) {
            principal += item('explorar', Apoia.appUrl('explorar.html'), 'compass', 'Explorar campanhas');
        }

        let criador = '';
        if (ehCriador && (temCampanhas || temPrestacao)) {
            criador = '<div class="side-label">Criador</div>';
            if (temCampanhas) {
                criador += item('nova', Apoia.appUrl('nova-campanha.html'), 'plus', 'Nova campanha');
            }
            if (temPrestacao) {
                criador += item('prestacao', Apoia.appUrl('prestacao-contas.html'), 'file', 'Prestação de contas');
            }
        }

        let admin = '';
        if (ehAdmin) {
            admin = '<div class="side-label">Administração</div>';
            if (temUtilizadores) {
                admin += item('utilizadores', Apoia.appUrl('admin/utilizadores.html'), 'users', 'Utilizadores');
            }
            admin += item('perfis', Apoia.appUrl('admin/perfis.html'), 'shield', 'Perfis');
            if (temRelatorios) {
                admin += item('relatorios', Apoia.appUrl('admin/relatorios.html'), 'target', 'Relatórios');
            }
        }

        let conta = '';
        if (!ehApoiador && temDoacoes) {
            conta += item('doacoes', Apoia.appUrl('minhas-doacoes.html'), 'wallet', 'As minhas doações');
        }
        conta += item('perfil', Apoia.appUrl('perfil.html'), 'user', 'O meu perfil');

        return (
            '<aside class="sidebar">' +
                '<a class="brand" href="' + Apoia.appUrl('index.html') + '">' +
                    '<span class="brand-mark">A</span>' +
                    '<span>Apoia<small>' + Apoia.esc(subtitulo) + '</small></span>' +
                '</a>' +
                (principal ? '<div class="side-label">Principal</div>' + principal : '') +
                criador +
                '<div class="side-label">Conta</div>' +
                conta +
                admin +
                '<div class="side-foot">' +
                    '<div class="side-user">' +
                        '<span class="avatar' + (ehAdmin ? ' amber' : '') + '" data-avatar-utilizador>' + Apoia.esc(u.iniciais) + '</span>' +
                        '<div><b data-nome-utilizador>' + Apoia.esc(u.nome) + '</b><span>' + Apoia.esc(Apoia.nomeEstado(perfil)) + '</span></div>' +
                    '</div>' +
                    '<a class="side-link" href="#" data-sair>' + Apoia.icone('logout') + ' Terminar sessão</a>' +
                '</div>' +
            '</aside>' +
            '<div class="sidebar-backdrop"></div>'
        );
    }

    function htmlTopbar(u, crumbs) {
        return (
            '<header class="topbar">' +
                '<button class="icon-btn" type="button" data-sidebar-toggle aria-label="Abrir menu">' + Apoia.icone('menu') + '</button>' +
                '<div class="crumbs">' + (crumbs || '') + '</div>' +
                '<div class="topbar-actions">' +
                    '<button class="icon-btn" type="button" data-btn-tema aria-label="Alternar tema claro/escuro">' + Apoia.icone(Apoia.temaActual() === 'escuro' ? 'sun' : 'moon') + '</button>' +
                    '<a class="icon-btn" href="' + Apoia.appUrl('perfil.html#notificacoes') + '" data-notificacoes aria-label="Notificações">' +
                        Apoia.icone('bell') +
                        (Apoia.naoLidas > 0 ? '<span class="ping"></span>' : '') +
                    '</a>' +
                    '<a class="avatar sm' + (u.tipo === 'administrador' ? ' amber' : '') + '" href="' + Apoia.appUrl('perfil.html') + '" title="O meu perfil" data-avatar-utilizador>' + Apoia.esc(u.iniciais) + '</a>' +
                '</div>' +
            '</header>'
        );
    }

    Apoia.carregarNotificacoes = async function () {
        if (!Apoia.utilizador) return;
        try {
            const dados = await Apoia.get('notificacao', 'listar', { limite: 5 });
            Apoia.notificacoes = dados.notificacoes || [];
            Apoia.naoLidas = Number(dados.naoLidas) || 0;
            $('[data-notificacoes] .ping').remove();
            if (Apoia.naoLidas > 0) {
                $('[data-notificacoes]').append('<span class="ping"></span>');
            }
        } catch (e) { /* silencioso */ }
    };

    Apoia.iniciarLayout = async function () {
        $('body').prepend(SPRITE);
        const layout = $('body').data('layout') || '';

        let sessao;
        try {
            sessao = await Apoia.garantirSessao();
        } catch (e) {
            Apoia.toast('Não foi possível ligar ao servidor. Recarregue a página.', 'error');
            return null;
        }

        const u = Apoia.utilizador;

        if (layout === 'publico') {
            $('body').prepend(htmlHeaderPublico());
            $('body').append(htmlFooterPublico());
        } else if (layout === 'app') {
            if (!u) {
                Apoia.irLogin();
                return null;
            }
            const esperado = $('body').data('perfil');
            if (esperado && u.tipo !== String(esperado)) {
                Apoia.irPara(Apoia.homePerfil(u.tipo));
                return null;
            }
            const perfis = $('body').data('perfis');
            if (perfis) {
                const permitidos = String(perfis).split(',').map(function (p) { return p.trim(); });
                if (permitidos.indexOf(u.tipo) === -1) {
                    Apoia.irPara(Apoia.homePerfil(u.tipo));
                    return null;
                }
            }
            const funcionalidadePagina = $('body').attr('data-funcionalidade');
            if (funcionalidadePagina && !Apoia.temFuncionalidade(funcionalidadePagina)) {
                const destino = Apoia.homePerfil(u.tipo);
                const actual = window.location.href.split('#')[0];
                Apoia.irPara(destino && destino !== actual ? destino : Apoia.appUrl('index.html'));
                return null;
            }

            await Apoia.carregarNotificacoes();

            const activo = $('body').data('activo') || '';
            const crumbs = $('body').data('crumbs') || '';
            const $main = $('main.page').first();
            if ($main.length) {
                const $shell = $('<div class="app-shell"></div>');
                const $principal = $('<div class="app-main"></div>');
                $principal.append(htmlTopbar(u, crumbs));
                $principal.append($main);
                $shell.append(htmlSidebar(u, activo)).append($principal);
                $('body').prepend($shell);
            }
        }

        Apoia.actualizarInterfaceUtilizador();
        Apoia.aplicarElementosPorPerfil();
        Apoia.consumirFlash();
        return sessao;
    };

    /* ---------- 11. Delegados globais de interface ---------- */
    $(document).on('click', '[data-btn-tema]', function (e) {
        e.preventDefault();
        Apoia.aplicarTema(Apoia.temaActual() === 'escuro' ? 'claro' : 'escuro');
    });

    $(document).on('click', '[data-sair]', function (e) {
        e.preventDefault();
        Apoia.sair();
    });

    /* Mostrar / ocultar campos de password. */
    $(document).on('click', '[data-ver-password]', function () {
        const $btn = $(this);
        const $input = $btn.closest('.campo-password').find('input').first();
        const mostrar = $input.attr('type') === 'password';
        $input.attr('type', mostrar ? 'text' : 'password');
        $btn
            .toggleClass('is-visible', mostrar)
            .attr('aria-pressed', mostrar ? 'true' : 'false')
            .attr('aria-label', mostrar ? 'Ocultar password' : 'Mostrar password');
    });

    $(document).on('click', '[data-modal-open]', function (e) {
        e.preventDefault();
        Apoia.abrirModal($(this).data('modal-open'));
    });

    $(document).on('click', '[data-modal-close]', function (e) {
        e.preventDefault();
        const $modal = $(this).closest('.modal');
        if ($modal.length) Apoia.fecharModal('#' + $modal.attr('id'));
    });

    $(document).on('click', '.nav-toggle', function () {
        const aberto = $('.site-nav').toggleClass('is-open').hasClass('is-open');
        $(this).attr('aria-expanded', aberto ? 'true' : 'false');
    });

    $(document).on('click', '[data-sidebar-toggle]', function () {
        $('.sidebar').toggleClass('is-open');
        $('.sidebar-backdrop').toggleClass('is-open');
    });

    $(document).on('click', '.sidebar-backdrop', function () {
        $('.sidebar').removeClass('is-open');
        $(this).removeClass('is-open');
    });

    $(document).on('click', '.tab[data-tab]', function () {
        const alvo = $(this).data('tab');
        $(this).closest('.tabs').find('.tab').removeClass('is-active');
        $(this).addClass('is-active');
        $('.tab-panel[data-panel]')
            .removeClass('is-active')
            .filter('[data-panel="' + alvo + '"]')
            .addClass('is-active');
    });

    $(document).on('click', 'a[href*="#"]', function (e) {
        const destino = new URL(this.href, location.href);
        if (destino.pathname !== location.pathname || !destino.hash) return;
        const alvo = document.querySelector(destino.hash);
        if (!alvo) return;
        e.preventDefault();
        $('.site-nav').removeClass('is-open');
        history.replaceState(null, '', destino.hash);
        alvo.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    /* Ao corrigir um campo, remove o erro visual desse campo. */
    $(document).on('input change', '.campo-invalido', function () {
        const $campo = $(this);
        $campo.removeClass('campo-invalido');
        const $field = fieldDoCampo($campo);
        if ($field) $field.find('.campo-erro').remove();
        else $campo.next('.campo-erro').remove();
    });

    Apoia.carregarScript = function (src) {
        return new Promise(function (resolve, reject) {
            const s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = reject;
            document.body.appendChild(s);
        });
    };
})(jQuery);
