/* =========================================================
   Apoia — Área de administração (HTML + Bootstrap 5 + jQuery)
   admin/pendentes.html, admin/publicadas.html, admin/validar.html,
   admin/utilizadores.html, admin/relatorios.html, admin/perfis.html
   ========================================================= */
(function ($) {
    'use strict';

    const A = window.Apoia;

    /* ---------- Auxiliares ---------- */

    function vazio(titulo, texto) {
        return '<div class="empty"><b>' + A.esc(titulo) + '</b>' + A.esc(texto || '') + '</div>';
    }

    function perfilTexto(tipo) {
        if (tipo === 'administrador') return 'Administrador';
        if (tipo === 'criador') return 'Criador';
        return 'Apoiador';
    }

    /* =========================================================
       Campanhas pendentes (admin/pendentes.html)
       ========================================================= */

    function iniciarPendentes() {
        const $lista = $('#lista-pendentes');
        const $recentes = $('#tabela-recentes');

        function cartaoPendente(c) {
            const id = Number(c.id);
            const cat = c.categoria && c.categoria.nome ? c.categoria.nome : 'Campanha';
            const catIcone = A.categoriaIcone(cat);
            const thumb = Number(c.thumb) || 1;
            const foto = c.foto ? A.url(c.foto) : null;
            const criador = c.criador && c.criador.nome ? c.criador.nome : 'Criador';
            const link = A.appUrl('admin/validar.html?id=' + id);
            const estiloThumb = 'width:110px;height:84px;min-height:0;flex:none;border-radius:12px' +
                (foto ? ";background-image:url('" + A.esc(foto) + "');background-size:cover;background-position:center" : '');

            return (
                '<div class="card card-pad">' +
                    '<div class="flex-between gap-16 flex-wrap">' +
                        '<div class="flex gap-16" style="align-items:flex-start;flex:1;min-width:0">' +
                            '<div class="campaign-thumb thumb-' + thumb + (foto ? ' tem-foto' : '') + '" style="' + estiloThumb + '"></div>' +
                            '<div style="max-width:52rem">' +
                                '<div class="flex gap-8 flex-wrap mb-8">' +
                                    '<span class="badge badge-primary">' + A.icone(catIcone) + A.esc(cat) + '</span>' +
                                    A.badgeEstado(c.estado) +
                                '</div>' +
                                '<h3 style="margin:0 0 4px"><a href="' + link + '">' + A.esc(c.titulo) + '</a></h3>' +
                                '<p class="text-sm text-muted mb-8">' + A.esc(A.resumir(c.descricao, 180)) + '</p>' +
                                '<div class="flex gap-16 flex-wrap text-sm text-muted">' +
                                    '<span class="flex gap-4">' + A.icone('user') + A.esc(criador) + '</span>' +
                                    '<span class="flex gap-4">' + A.icone('wallet') + 'Meta: ' + A.mt(c.metaFinanceira) + '</span>' +
                                    '<span class="flex gap-4">' + A.icone('calendar') + 'Início: ' + A.dataCurta(c.dataInicio) + '</span>' +
                                    '<span class="flex gap-4">' + A.icone('clock') + 'Limite: ' + A.dataCurta(c.dataLimite) + '</span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<a class="btn btn-primary" href="' + link + '">' + A.icone('shield') + ' Analisar</a>' +
                    '</div>' +
                '</div>'
            );
        }

        function linhaRecente(r) {
            const campanha = r.campanha;
            const decisao = A.badgeEstado(r.decisao);
            const criador = campanha && campanha.criador && campanha.criador.nome ? campanha.criador.nome : '—';

            return (
                '<tr>' +
                    '<td>' +
                        (campanha
                            ? '<a href="' + A.appUrl('admin/validar.html?id=' + Number(campanha.id)) + '">' + A.esc(campanha.titulo) + '</a>'
                            : 'Campanha removida') +
                    '</td>' +
                    '<td>' + A.esc(criador) + '</td>' +
                    '<td>' + decisao + '</td>' +
                    '<td>' + A.dataCurta(r.data) + '</td>' +
                    '<td>' + A.esc(r.administrador || '—') + '</td>' +
                '</tr>'
            );
        }

        A.get('campanha', 'pendentes').then(function (d) {
            const est = d.estatisticas || {};
            const pendentes = d.pendentes || [];
            const recentes = d.recentes || [];

            const totalPendentes = Number(est.pendentes) || pendentes.length;
            $('#stat-pendentes').text(A.numero(totalPendentes));
            $('#stat-aprovadas').text(A.numero(est.aprovadas));
            $('#stat-rejeitadas').text(A.numero(est.rejeitadas));
            $('#stat-publicadas').text(A.numero(est.publicadas));
            $('#total-por-validar').text(A.numero(totalPendentes));

            if (pendentes.length === 0) {
                $lista.html(
                    '<div class="empty">' +
                        '<b>Nenhuma campanha pendente</b>' +
                        'Todas as submissões foram analisadas.' +
                    '</div>'
                );
            } else {
                $lista.html(pendentes.map(cartaoPendente).join(''));
            }

            if (recentes.length === 0) {
                $recentes.html(
                    '<tr><td colspan="5">' +
                        vazio('Sem decisões registadas', 'As validações aparecem aqui.') +
                    '</td></tr>'
                );
            } else {
                $recentes.html(recentes.map(linhaRecente).join(''));
            }
        }).catch(function (erro) {
            const mensagem = (erro && erro.mensagem) || 'Não foi possível carregar as campanhas pendentes.';
            $lista.html(vazio('Não foi possível carregar as campanhas', mensagem));
            $recentes.html('<tr><td colspan="5">' + vazio('Não foi possível carregar as decisões', mensagem) + '</td></tr>');
            A.toast(mensagem, 'error');
        });
    }

    /* =========================================================
       Campanhas publicadas (admin/publicadas.html)
       ========================================================= */

    function iniciarPublicadas() {
        const $tbody = $('#tabela-publicadas');
        const $filtro = $('#filtro-categoria-publicadas');
        let campanhas = [];
        let categoriasCarregadas = false;

        function linhaPublicada(c) {
            const id = Number(c.id);
            const link = A.appUrl('admin/validar.html?id=' + id + '&origem=publicadas');
            const criador = c.criador && c.criador.nome ? c.criador.nome : '—';
            const cat = c.categoria && c.categoria.nome ? c.categoria.nome : '—';
            const catId = c.categoria && c.categoria.id ? Number(c.categoria.id) : 0;
            const catHtml = cat !== '—'
                ? '<span class="badge badge-primary">' + A.icone(A.categoriaIcone(cat)) + A.esc(cat) + '</span>'
                : '—';
            return (
                '<tr data-categoria="' + catId + '">' +
                    '<td><a href="' + link + '">' + A.esc(c.titulo) + '</a></td>' +
                    '<td>' + catHtml + '</td>' +
                    '<td>' + A.esc(criador) + '</td>' +
                    '<td>' + A.badgeEstado(c.estado) + '</td>' +
                    '<td>' + A.dataCurta(c.dataInicio) + '</td>' +
                    '<td>' + A.dataCurta(c.dataLimite) + '</td>' +
                    '<td><b>' + A.mt(c.valorArrecadado) + '</b></td>' +
                    '<td class="text-right"><a class="btn btn-sm btn-outline" href="' + link + '">' +
                        A.icone('shield') + 'Analisar / Suspender</a></td>' +
                '</tr>'
            );
        }

        function preencherCategorias(lista) {
            const vistas = {};
            const opcoes = ['<option value="todas">Todas as categorias</option>'];
            (lista || []).forEach(function (cat) {
                const id = Number(cat.id);
                if (id <= 0 || vistas[id]) return;
                vistas[id] = true;
                opcoes.push('<option value="' + id + '">' + A.esc(cat.nome || 'Categoria') + '</option>');
            });
            const seleccionada = String($filtro.val() || 'todas');
            $filtro.html(opcoes.join(''));
            if ($filtro.find('option[value="' + seleccionada + '"]').length) {
                $filtro.val(seleccionada);
            }
        }

        function aplicarFiltro() {
            const categoria = String($filtro.val() || 'todas');
            const visiveis = campanhas.filter(function (c) {
                if (categoria === 'todas') return true;
                return c.categoria && Number(c.categoria.id) === parseInt(categoria, 10);
            });
            $('#publicadas-visiveis').text(A.numero(visiveis.length));

            if (campanhas.length === 0) {
                $tbody.html(
                    '<tr><td colspan="8">' +
                        vazio('Sem campanhas publicadas', 'As campanhas aprovadas ou encerradas aparecem aqui.') +
                    '</td></tr>'
                );
            } else if (visiveis.length === 0) {
                $tbody.html(
                    '<tr><td colspan="8">' +
                        vazio('Sem campanhas nesta categoria', 'Escolha outra categoria ou mostre todas as campanhas.') +
                    '</td></tr>'
                );
            } else {
                $tbody.html(visiveis.map(linhaPublicada).join(''));
            }
        }

        $filtro.on('change', aplicarFiltro);

        A.get('campanha', 'publicadas').then(function (d) {
            const est = d.estatisticas || {};
            campanhas = d.campanhas || [];

            $('#stat-total-publicadas').text(A.numero(est.total));
            $('#stat-aprovadas-publicadas').text(A.numero(est.aprovadas));
            $('#stat-encerradas-publicadas').text(A.numero(est.encerradas));
            $('#stat-arrecadado-publicadas').text(A.mt(est.arrecadado));
            $('#total-publicadas').text(A.numero(est.total));

            if (!categoriasCarregadas) {
                const derivadas = [];
                const vistas = {};
                campanhas.forEach(function (c) {
                    if (c.categoria && c.categoria.id && !vistas[c.categoria.id]) {
                        vistas[c.categoria.id] = true;
                        derivadas.push({ id: c.categoria.id, nome: c.categoria.nome });
                    }
                });
                preencherCategorias(derivadas);
            }
            aplicarFiltro();
        }).catch(function (erro) {
            const mensagem = (erro && erro.mensagem) || 'Não foi possível carregar as campanhas publicadas.';
            $tbody.html('<tr><td colspan="8">' + vazio('Não foi possível carregar as campanhas publicadas', mensagem) + '</td></tr>');
            A.toast(mensagem, 'error');
        });

        A.get('categoria', 'listar').then(function (categorias) {
            categoriasCarregadas = true;
            preencherCategorias(Array.isArray(categorias) ? categorias : []);
            aplicarFiltro();
        }).catch(function () {
            /* O filtro mantém as categorias existentes nas campanhas carregadas. */
        });
    }

    /* =========================================================
       Análise / validação de campanha (admin/validar.html)
       ========================================================= */

    function iniciarValidar() {
        const id = parseInt(A.parametro('id') || '0', 10) || 0;
        const origem = A.parametro('origem') === 'publicadas' ? 'publicadas' : 'pendentes';
        const paginaOrigem = origem === 'publicadas' ? 'admin/publicadas.html' : 'admin/pendentes.html';
        const $conteudo = $('#admin-validar-conteudo');
        const $formRejeitar = $('#form-rejeitar');
        const $formSuspender = $('#form-suspender');
        let campanha = null;

        if (origem === 'publicadas') {
            const urlPublicadas = A.appUrl('admin/publicadas.html');
            $('#voltar-origem').attr('href', urlPublicadas).html(A.icone('arrow-left') + ' Voltar às publicadas');
            $('.crumbs').html('<a href="' + urlPublicadas + '">Campanhas publicadas</a> / <b>Análise</b>');
            $('.side-link.is-active').removeClass('is-active');
            $('.side-link').filter(function () {
                return this.getAttribute('href') === urlPublicadas;
            }).addClass('is-active');
        }

        function mostrarNaoEncontrada(mensagem) {
            campanha = null;
            $conteudo.html(
                '<div class="empty mt-32">' +
                    '<b>Campanha não encontrada</b>' +
                    A.esc(mensagem || 'A campanha indicada não existe ou não está disponível.') +
                    '<div class="mt-16"><a class="btn btn-primary" href="' + A.appUrl(paginaOrigem) + '">' +
                        (origem === 'publicadas' ? 'Voltar às campanhas publicadas' : 'Voltar à fila de validação') +
                    '</a></div>' +
                '</div>'
            );
        }

        function alertaNaoPendente(c) {
            if (c.estado === 'suspensa') {
                const suspensao = (c.historico || []).filter(function (h) { return h.decisao === 'suspensa'; })[0];
                return (
                    '<div class="alert alert-danger">' +
                        A.icone('alert') +
                        '<div>' +
                            '<b>Campanha suspensa</b>' +
                            'Esta campanha foi retirada da plataforma e já não recebe doações.' +
                            (suspensao && suspensao.motivoRejeicao
                                ? '<div class="text-sm mt-8"><b>Motivo:</b> ' + A.esc(suspensao.motivoRejeicao) + '</div>'
                                : '') +
                        '</div>' +
                    '</div>'
                );
            }
            const publicada = c.estado === 'aprovada' || c.estado === 'encerrada';
            if (publicada) {
                return (
                    '<div class="alert alert-success">' +
                        A.icone('check') +
                        '<div>' +
                            '<b>Campanha ' + A.esc(A.nomeEstado(c.estado)) + '</b>' +
                            'Esta campanha já foi validada e publicada. Pode suspendê-la abaixo se detectar fraude ou violação das regras.' +
                        '</div>' +
                    '</div>'
                );
            }
            return (
                '<div class="alert alert-danger">' +
                    A.icone('x') +
                    '<div>' +
                        '<b>Campanha ' + A.esc(A.nomeEstado(c.estado)) + '</b>' +
                        'Esta campanha já foi analisada e não pode ser decidida novamente.' +
                    '</div>' +
                '</div>'
            );
        }

        function htmlChecklistAuto(itens) {
            if (!itens || !itens.length) return '';
            return (
                '<div class="card card-pad">' +
                    '<h4>Checklist preenchida automaticamente</h4>' +
                    '<p class="text-sm text-muted">Gerada a partir dos dados submetidos pelo criador. Confirme apenas se está tudo de acordo.</p>' +
                    '<div class="checklist-auto">' +
                        itens.map(function (it) {
                            const ok = !!it.ok;
                            return (
                                '<div class="checklist-item ' + (ok ? 'is-ok' : 'is-warn') + '">' +
                                    '<span class="checklist-icon">' + A.icone(ok ? 'check' : 'alert') + '</span>' +
                                    '<div>' +
                                        '<b>' + A.esc(it.numero) + '. ' + A.esc(it.item) + '</b>' +
                                        '<div class="text-xs text-muted">' + A.esc(it.detalhe || '') + '</div>' +
                                    '</div>' +
                                '</div>'
                            );
                        }).join('') +
                    '</div>' +
                '</div>'
            );
        }

        function renderCampanha(c) {
            campanha = c;
            const cat = c.categoria && c.categoria.nome ? c.categoria.nome : 'Campanha';
            const catIcone = A.categoriaIcone(cat);
            const thumb = Number(c.thumb) || 1;
            const foto = c.foto ? A.url(c.foto) : null;
            const anexos = c.anexos || [];
            const historico = c.historico || [];
            const totalDocs = anexos.length;
            const rotuloDocs = totalDocs === 1 ? 'documento' : 'documentos';
            const rotuloFicheiros = totalDocs === 1 ? 'ficheiro' : 'ficheiros';
            const criador = c.criador || {};
            const criadorNome = criador.nome || 'Criador';
            const criadorEmail = criador.email || '';
            const criadorIniciais = criador.iniciais || 'C';
            const descricaoHtml = A.esc(c.descricao || '').replace(/\r\n|\r|\n/g, '<br>');
            const checklistHtml = htmlChecklistAuto(c.checklist);

            const estiloCapa = 'height:200px;border-radius:16px 16px 0 0' +
                (foto ? ";background-image:url('" + A.esc(foto) + "');background-size:cover;background-position:center" : '');

            let documentosHtml = '';
            if (totalDocs === 0) {
                documentosHtml = '<p class="text-sm text-muted mb-0">Esta campanha não tem documentos anexados.</p>';
            } else {
                documentosHtml = anexos.map(function (a) {
                    return (
                        '<div class="flex-between gap-12 list-row">' +
                            '<span class="flex gap-8">' + A.icone('file') + A.esc(a.nomeFicheiro || 'Documento') + '</span>' +
                            '<a class="btn btn-sm btn-outline" href="' + A.esc(A.url(a.caminho)) + '" target="_blank" rel="noopener">' +
                                A.icone('eye') + 'Abrir' +
                            '</a>' +
                        '</div>'
                    );
                }).join('');
            }
            const guiaDocsCategoria = c.categoria && (c.categoria.documentos || []).length
                ? '<div class="mt-16">' + A.documentosCategoriaHtml(c.categoria, 'Documentos importantes para a categoria ' + c.categoria.nome) + '</div>'
                : '';

            let decisaoHtml = '';
            if (c.estado === 'pendente') {
                decisaoHtml =
                    '<div class="card card-pad" id="acoes-validacao">' +
                        '<h4>Decisão</h4>' +
                        '<p class="text-sm text-muted">Confirme se as informações e o conteúdo estão de acordo com a checklist automática. A aprovação publica a campanha imediatamente.</p>' +
                        '<button class="btn btn-success btn-block" type="button" id="btn-aprovar">' +
                            A.icone('check') + ' Confirmar e publicar' +
                        '</button>' +
                        '<button class="btn btn-outline btn-block mt-8" type="button" data-modal-open="#modal-rejeitar">' +
                            A.icone('x') + ' Rejeitar campanha' +
                        '</button>' +
                    '</div>';
            } else if (c.estado === 'aprovada' || c.estado === 'encerrada') {
                decisaoHtml = alertaNaoPendente(c) +
                    '<div class="card card-pad" id="acoes-suspensao">' +
                        '<h4>Suspender campanha</h4>' +
                        '<p class="text-sm text-muted">Se detectar fraude, informação falsa ou violação das regras, retire a campanha da plataforma. Deixa de estar visível e de receber doações.</p>' +
                        '<button class="btn btn-danger btn-block" type="button" data-modal-open="#modal-suspender">' +
                            A.icone('lock') + ' Suspender campanha' +
                        '</button>' +
                    '</div>';
            } else {
                decisaoHtml = alertaNaoPendente(c);
            }

            let historicoHtml = '';
            if (historico.length > 0) {
                historicoHtml =
                    '<div class="card card-pad">' +
                        '<h4>Histórico de decisões</h4>' +
                        historico.map(function (h) {
                            return (
                                '<div class="text-sm" style="padding:8px 0;border-bottom:1px solid var(--line)">' +
                                    '<b>' + A.esc(A.nomeEstado(h.decisao)) + '</b> · ' + A.dataCurta(h.data) +
                                    (h.motivoRejeicao
                                        ? '<div class="text-muted">' + A.esc(h.motivoRejeicao) + '</div>'
                                        : '') +
                                '</div>'
                            );
                        }).join('') +
                    '</div>';
            }

            $conteudo.html(
                '<div class="grid grid-admin">' +
                    '<div class="grid">' +
                        '<div class="card">' +
                            '<div class="detail-cover thumb-' + thumb + (foto ? ' tem-foto' : '') + '" style="' + estiloCapa + '">' +
                                '<div class="cover-tags">' +
                                    '<span class="badge badge-glass">' + A.icone(catIcone) + A.esc(cat) + '</span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="card-body">' +
                                '<h2 style="font-size:1.5rem">' + A.esc(c.titulo) + '</h2>' +
                                '<p class="text-muted">' + A.esc(A.resumir(c.descricao, 260)) + '</p>' +
                                '<div class="grid grid-3 mt-16">' +
                                    '<div>' +
                                        '<div class="text-xs text-muted strong label-caps">Meta financeira</div>' +
                                        '<div class="strong">' + A.mt(c.metaFinanceira) + '</div>' +
                                    '</div>' +
                                    '<div>' +
                                        '<div class="text-xs text-muted strong label-caps">Data limite</div>' +
                                        '<div class="strong">' + A.dataLonga(c.dataLimite) + '</div>' +
                                    '</div>' +
                                    '<div>' +
                                        '<div class="text-xs text-muted strong label-caps">Início</div>' +
                                        '<div class="strong">' + A.dataLonga(c.dataInicio) + '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +

                        '<div class="card">' +
                            '<div class="card-head"><h3>Descrição apresentada</h3></div>' +
                            '<div class="card-body">' +
                                '<p class="text-sm text-ink-2">' + descricaoHtml + '</p>' +
                                '<div class="flex gap-8 flex-wrap mt-8">' +
                                    '<span class="badge badge-primary">Meta definida</span>' +
                                    '<span class="badge badge-primary">' + totalDocs + ' ' + rotuloDocs + '</span>' +
                                    '<span class="badge badge-success">Criador identificado</span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +

                        '<div class="card">' +
                            '<div class="card-head">' +
                                '<h3>Documentos de suporte</h3>' +
                                '<span class="text-sm text-muted">' + totalDocs + ' ' + rotuloFicheiros + '</span>' +
                            '</div>' +
                            '<div class="card-body">' + documentosHtml + guiaDocsCategoria + '</div>' +
                        '</div>' +
                    '</div>' +

                    '<aside class="grid">' +
                        '<div class="card card-pad">' +
                            '<h4>Dados do criador</h4>' +
                            '<div class="creator-row mt-16">' +
                                '<span class="avatar lg">' + A.esc(criadorIniciais) + '</span>' +
                                '<div>' +
                                    '<b>' + A.esc(criadorNome) + '</b>' +
                                    (criadorEmail ? '<div class="text-sm text-muted">' + A.esc(criadorEmail) + '</div>' : '') +
                                '</div>' +
                            '</div>' +
                            '<hr>' +
                            '<div class="flex-between text-sm mb-8"><span class="text-muted">Perfil</span><b>Criador</b></div>' +
                            '<div class="flex-between text-sm"><span class="text-muted">Estado</span><span>' + A.badgeEstado(c.estado) + '</span></div>' +
                        '</div>' +

                        checklistHtml +
                        decisaoHtml +
                        historicoHtml +
                    '</aside>' +
                '</div>'
            );
        }

        /* ---------- Modais ---------- */

        $('#modal-rejeitar').on('show.bs.modal', function () {
            if ($formRejeitar.length && $formRejeitar[0].reset) $formRejeitar[0].reset();
            A.limparErros($formRejeitar);
        });

        $('#modal-suspender').on('show.bs.modal', function () {
            if ($formSuspender.length && $formSuspender[0].reset) $formSuspender[0].reset();
            A.limparErros($formSuspender);
        });

        $conteudo.on('click', '#btn-aprovar', function () {
            if (!campanha) return;

            const $btn = $(this);
            A.botaoOcupado($btn, true, 'A publicar…');

            A.post('campanha', 'aprovar', { id: id }).then(function () {
                A.irPara('admin/pendentes.html', 'Campanha aprovada e publicada. O criador foi notificado.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                const mensagem = (erro && erro.mensagem) || 'Não foi possível aprovar a campanha.';
                A.toast(mensagem, 'error');
            });
        });

        $formRejeitar.on('submit', function (e) {
            e.preventDefault();
            if (!campanha) return;

            const msgMotivo = 'Indique um motivo de rejeição com pelo menos 15 caracteres.';
            const erros = A.validar($formRejeitar, [
                {
                    campo: 'motivo',
                    obrigatorio: true,
                    minLen: 15,
                    msgObrigatorio: msgMotivo,
                    msg: msgMotivo
                }
            ]);
            if (A.temErros(erros)) {
                A.mostrarErros($formRejeitar, erros);
                return;
            }
            A.limparErros($formRejeitar);

            const $btn = $('#btn-rejeitar');
            A.botaoOcupado($btn, true, 'A rejeitar…');

            A.post('campanha', 'rejeitar', {
                id: id,
                motivo: $.trim(String($('#motivo-rejeicao').val() || ''))
            }).then(function () {
                A.irPara('admin/pendentes.html', 'Campanha rejeitada e criador notificado.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($formRejeitar, erro);
            });
        });

        $formSuspender.on('submit', function (e) {
            e.preventDefault();
            if (!campanha) return;

            const msgMotivo = 'Indique um motivo de suspensão com pelo menos 15 caracteres.';
            const erros = A.validar($formSuspender, [
                {
                    campo: 'motivo',
                    obrigatorio: true,
                    minLen: 15,
                    msgObrigatorio: msgMotivo,
                    msg: msgMotivo
                }
            ]);
            if (A.temErros(erros)) {
                A.mostrarErros($formSuspender, erros);
                return;
            }
            A.limparErros($formSuspender);

            const $btn = $('#btn-suspender');
            A.botaoOcupado($btn, true, 'A suspender…');

            A.post('campanha', 'suspender', {
                id: id,
                motivo: $.trim(String($('#motivo-suspensao').val() || ''))
            }).then(function () {
                A.irPara(paginaOrigem, 'Campanha suspensa e retirada da plataforma. O criador foi notificado.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($formSuspender, erro);
            });
        });

        /* ---------- Carregar campanha ---------- */

        if (id <= 0) {
            mostrarNaoEncontrada('A campanha indicada não existe.');
            return;
        }

        $conteudo.html('<div class="empty mt-32"><b>A carregar campanha…</b>Aguarde um momento.</div>');

        A.get('campanha', 'ver', { id: id }).then(function (c) {
            if (!c) {
                mostrarNaoEncontrada('A campanha indicada não existe.');
                return;
            }
            renderCampanha(c);
        }).catch(function (erro) {
            const mensagem = (erro && erro.status === 404)
                ? 'A campanha indicada não existe.'
                : ((erro && erro.status === 403)
                    ? 'Não tem permissão para analisar esta campanha.'
                    : ((erro && erro.mensagem) || 'Não foi possível carregar a campanha.'));
            mostrarNaoEncontrada(mensagem);
        });
    }

    /* =========================================================
       Utilizadores (admin/utilizadores.html)
       ========================================================= */

    function iniciarUtilizadores() {
        const $tbody = $('#tabela-utilizadores');
        const $pesquisa = $('#pesquisa-utilizador');
        const $filtro = $('#filtro-perfil');
        const estado = { lista: [] };

        function linhaUtilizador(u) {
            const id = Number(u.id);
            const proprio = !!u.proprio;
            const admin = u.tipo === 'administrador';
            const activo = u.estado === 'activo';
            const acaoEstado = activo ? 'bloquear' : 'activar';

            let acoes = '';
            if (proprio) {
                acoes = '<span class="text-sm text-muted">Sessão actual</span>';
            } else {
                acoes =
                    '<div class="flex gap-8 actions-end">' +
                        '<button class="btn btn-sm btn-outline" type="button" data-acao="' + acaoEstado + '"' +
                            ' data-id="' + id + '" data-nome="' + A.esc(u.nome) + '">' +
                            A.icone(activo ? 'lock' : 'check') + (activo ? 'Bloquear' : 'Activar') +
                        '</button>' +
                        '<button class="btn btn-sm btn-outline" type="button" data-acao="apagar"' +
                            ' data-id="' + id + '" data-nome="' + A.esc(u.nome) + '">' +
                            A.icone('trash') + 'Remover' +
                        '</button>' +
                    '</div>';
            }

            return (
                '<tr data-perfil="' + A.esc(u.tipo) + '" data-texto="' + A.esc((u.nome + ' ' + u.email).toLowerCase()) + '">' +
                    '<td>' +
                        '<div class="creator-row">' +
                            '<span class="avatar sm' + (admin ? ' amber' : '') + '">' + A.esc(u.iniciais) + '</span>' +
                            '<div>' +
                                '<b>' + A.esc(u.nome) + (proprio ? ' <span class="text-xs text-muted">(eu)</span>' : '') + '</b>' +
                                '<div class="text-sm text-muted">' + A.esc(u.email) + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</td>' +
                    '<td>' + A.esc(perfilTexto(u.tipo)) + '</td>' +
                    '<td>' + A.esc(u.email) + '</td>' +
                    '<td>' + A.badgeEstado(u.estado) + '</td>' +
                    '<td>' + A.dataCurta(u.dataRegisto) + '</td>' +
                    '<td class="text-right">' + acoes + '</td>' +
                '</tr>'
            );
        }

        function aplicarFiltro() {
            if (estado.lista.length === 0) {
                $tbody.html(
                    '<tr data-vazio="1"><td colspan="6">' +
                        vazio('Sem utilizadores', 'Ainda não existem contas registadas.') +
                    '</td></tr>'
                );
                $('#utilizadores-total').text('0');
                return;
            }

            const q = $.trim(String($pesquisa.val() || '')).toLowerCase();
            const perfil = String($filtro.val() || 'todos');
            let visiveis = 0;

            $tbody.find('tr[data-perfil]').each(function () {
                const $tr = $(this);
                const okPerfil = perfil === 'todos' || String($tr.attr('data-perfil')) === perfil;
                const okTexto = q === '' || String($tr.attr('data-texto') || '').indexOf(q) !== -1;
                const mostrar = okPerfil && okTexto;
                $tr.toggle(mostrar);
                if (mostrar) visiveis++;
            });

            $tbody.find('tr[data-vazio]').remove();
            if (visiveis === 0) {
                $tbody.append(
                    '<tr data-vazio="1"><td colspan="6">' +
                        vazio('Sem resultados', 'Ajuste a pesquisa ou o filtro de perfil.') +
                    '</td></tr>'
                );
            }
            $('#utilizadores-total').text(A.numero(visiveis));
        }

        function carregar() {
            return A.get('utilizador', 'listar').then(function (d) {
                const est = d.estatisticas || {};
                estado.lista = d.utilizadores || [];

                $('#stat-total').text(A.numero(est.total));
                $('#stat-criadores').text(A.numero(est.criadores));
                $('#stat-apoiadores').text(A.numero(est.apoiadores));
                $('#stat-bloqueados').text(A.numero(est.bloqueados));

                $tbody.html(estado.lista.map(linhaUtilizador).join(''));
                aplicarFiltro();
            }).catch(function (erro) {
                const mensagem = (erro && erro.mensagem) || 'Não foi possível carregar os utilizadores.';
                $tbody.html('<tr><td colspan="6">' + vazio('Não foi possível carregar os utilizadores', mensagem) + '</td></tr>');
                A.toast(mensagem, 'error');
            });
        }

        $pesquisa.on('input', aplicarFiltro);
        $filtro.on('change', aplicarFiltro);

        $tbody.on('click', '[data-acao]', function () {
            const $btn = $(this);
            const acao = String($btn.attr('data-acao') || '');
            const id = parseInt($btn.attr('data-id'), 10) || 0;
            const nome = String($btn.attr('data-nome') || '');
            if (id <= 0 || !acao) return;

            let titulo = '';
            let mensagem = '';
            let textoBotao = '';
            if (acao === 'bloquear') {
                titulo = 'Bloquear conta';
                mensagem = 'Bloquear a conta de ' + nome + '? O utilizador deixa de conseguir iniciar sessão.';
                textoBotao = 'Bloquear';
            } else if (acao === 'activar') {
                titulo = 'Activar conta';
                mensagem = 'Activar a conta de ' + nome + '? O utilizador volta a poder iniciar sessão.';
                textoBotao = 'Activar';
            } else if (acao === 'apagar') {
                titulo = 'Remover conta';
                mensagem = 'Remover definitivamente a conta de ' + nome + '? Esta acção não pode ser anulada.';
                textoBotao = 'Remover';
            } else {
                return;
            }

            A.confirmar(mensagem, titulo, textoBotao).then(function (sim) {
                if (!sim) return;
                A.botaoOcupado($btn, true, 'A processar…');
                A.post('utilizador', acao, { id: id }).then(function () {
                    const sucesso = acao === 'bloquear'
                        ? 'Conta bloqueada.'
                        : (acao === 'activar' ? 'Conta activada.' : 'Conta removida.');
                    A.toast(sucesso, 'success');
                    return carregar();
                }).catch(function (erro) {
                    A.botaoOcupado($btn, false);
                    A.toast((erro && erro.mensagem) || 'Não foi possível actualizar a conta.', 'error');
                });
            });
        });

        carregar();
    }

    /* =========================================================
       Relatórios (admin/relatorios.html)
       ========================================================= */

    function iniciarRelatorios() {
        const permitidos = ['6m', 'ano', 'tudo'];
        let periodo = String(A.parametro('periodo') || '6m');
        if (permitidos.indexOf(periodo) === -1) periodo = '6m';

        const $select = $('#select-periodo');
        const $btnCsv = $('#btn-csv');
        const $grafico = $('#grafico-mensal');
        const mesesAbrev = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

        $select.val(periodo);
        $select.on('change', function () {
            if (this.form) this.form.submit();
        });

        $btnCsv.attr(
            'href',
            A.apiUrl + '?object=relatorio&funcao=csv&periodo=' + encodeURIComponent(periodo)
        );

        function renderMensal(mensal) {
            const lista = mensal || [];
            $('#badge-meses').text(lista.length + ' meses');

            if (lista.length === 0) {
                $grafico.html(
                    '<div class="empty">' +
                        '<b>Sem doações no período</b>' +
                        'Escolha outro período ou aguarde novas contribuições.' +
                    '</div>'
                );
                return;
            }

            let maximo = 0;
            lista.forEach(function (m) {
                const valor = Number(m.valor) || 0;
                if (valor > maximo) maximo = valor;
            });

            const barras = lista.map(function (m) {
                const valor = Number(m.valor) || 0;
                const altura = maximo > 0 ? Math.max(4, Math.round((valor / maximo) * 100)) : 4;
                const indice = parseInt(String(m.mes || '').substring(5, 7), 10) - 1;
                const rotulo = (indice >= 0 && indice < mesesAbrev.length)
                    ? mesesAbrev[indice]
                    : String(m.mes || '');
                return (
                    '<div class="chart-bar" title="' + A.esc(A.mt(valor)) + '">' +
                        '<div class="bar" style="height:' + altura + '%"></div>' +
                        '<span>' + A.esc(rotulo) + '</span>' +
                    '</div>'
                );
            }).join('');

            $grafico.html('<div class="chart-bars">' + barras + '</div>');
        }

        function formatarPercentagem(valor) {
            const n = Number(valor) || 0;
            return n.toFixed(1).replace('.', ',');
        }

        function renderCategorias(categorias) {
            const cores = ['var(--primary)', 'var(--accent)', '#38bdf8', '#e2e8f0'];
            const lista = categorias || [];
            const segmentos = [];
            const legenda = [];
            let acumulado = 0;

            lista.forEach(function (item, indice) {
                const p = Number(item.percentagem) || 0;
                const outras = item.nome === 'Outras';
                const cor = outras ? '#e2e8f0' : (cores[indice] || '#e2e8f0');

                if (outras) {
                    segmentos.push(cor + ' ' + acumulado + '% 100%');
                    acumulado = 100;
                } else {
                    const proximo = acumulado + p;
                    segmentos.push(cor + ' ' + acumulado + '% ' + proximo + '%');
                    acumulado = proximo;
                }

                legenda.push(
                    '<div class="legend-item">' +
                        '<span class="sw" style="background:' + A.esc(cor) + '"></span>' +
                        A.esc(item.nome) +
                        ' <b>' + formatarPercentagem(p) + '%</b>' +
                    '</div>'
                );
            });

            const gradiente = segmentos.length > 0 ? segmentos.join(',') : '#e2e8f0 0% 100%';
            $('#donut-categorias').html(
                '<div class="donut" style="background:conic-gradient(' + A.esc(gradiente) + ')">' +
                    '<div class="donut-label"><b>100%</b><span>do arrecadado</span></div>' +
                '</div>'
            );

            if (legenda.length === 0) {
                $('#legenda-categorias').html('<div class="legend-item">Sem valores arrecadados.</div>');
            } else {
                $('#legenda-categorias').html(legenda.join(''));
            }
        }

        function renderTop(top) {
            const $tbody = $('#tabela-top');
            const lista = top || [];
            if (lista.length === 0) {
                $tbody.html(
                    '<tr><td colspan="5">' +
                        vazio('Sem arrecadação', 'Ainda não existem doações registadas.') +
                    '</td></tr>'
                );
                return;
            }

            $tbody.html(lista.map(function (c) {
                const id = Number(c.id);
                const cat = c.categoria && c.categoria.nome ? c.categoria.nome : '—';
                const pct = Number(c.percentagem) || 0;
                const largura = Math.min(100, Math.max(0, pct));
                return (
                    '<tr>' +
                        '<td><a href="' + A.appUrl('campanha.html?id=' + Number(id)) + '">' + A.esc(c.titulo) + '</a></td>' +
                        '<td>' + A.esc(cat) + '</td>' +
                        '<td><b>' + A.mt(c.valorArrecadado) + '</b></td>' +
                        '<td>' + A.numero(c.apoiadores) + '</td>' +
                        '<td>' +
                            '<div class="progress-row">' +
                                '<span class="text-sm text-muted">de ' + A.mt(c.metaFinanceira) + '</span>' +
                                '<b>' + pct + '%</b>' +
                            '</div>' +
                            '<div class="progress thin"><span style="width:' + largura + '%"></span></div>' +
                        '</td>' +
                    '</tr>'
                );
            }).join(''));
        }

        A.get('relatorio', 'resumo', { periodo: periodo }).then(function (d) {
            const est = d.estatisticas || {};

            $('#stat-total').text(A.mt(est.total));
            $('#stat-contribuicoes').text(A.numero(est.contribuicoes));
            $('#stat-taxa').text((Number(est.taxaConclusao) || 0) + '%');
            $('#stat-taxa-nota').text(
                (Number(est.comMeta) || 0) + ' de ' + (Number(est.publicadas) || 0) + ' campanhas atingiram a meta'
            );
            $('#stat-media').text(A.mt(est.media));

            renderMensal(d.mensal);
            renderCategorias(d.categorias);
            renderTop(d.topCampanhas);
        }).catch(function (erro) {
            const mensagem = (erro && erro.mensagem) || 'Não foi possível carregar o relatório.';
            $grafico.html(vazio('Não foi possível carregar o relatório', mensagem));
            $('#tabela-top').html('<tr><td colspan="5">' + vazio('Não foi possível carregar o relatório', mensagem) + '</td></tr>');
            A.toast(mensagem, 'error');
        });
    }

    /* =========================================================
       Perfis e funcionalidades (admin/perfis.html)
       ========================================================= */

    function iniciarPerfis() {
        const $lista = $('#lista-perfis');
        const $formNovo = $('#form-novo-perfil');
        const $formAdd = $('#form-add-funcionalidade');
        const $checkboxes = $('#novo-perfil-funcionalidades');
        const $selectFunc = $('#select-funcionalidade-existente');
        const estado = { perfis: [], funcionalidades: [] };

        function pluralFuncionalidades(n) {
            return n === 1 ? '1 funcionalidade' : n + ' funcionalidades';
        }

        function render() {
            if (estado.perfis.length === 0) {
                $lista.html(
                    '<div class="span-all">' +
                        vazio('Sem perfis', 'Crie o primeiro perfil através do botão «Novo perfil».') +
                    '</div>'
                );
                return;
            }

            $lista.html(estado.perfis.map(function (p) {
                const id = Number(p.id);
                const funcs = p.funcionalidades || [];
                const linhas = funcs.length
                    ? funcs.map(function (f) {
                        const idF = Number(f.id);
                        return (
                            '<div class="flex-between gap-12 list-row">' +
                                '<div>' +
                                    '<b>' + A.esc(f.nome) + '</b>' +
                                    (f.descricao ? '<div class="text-xs text-muted">' + A.esc(f.descricao) + '</div>' : '') +
                                '</div>' +
                                '<button class="btn btn-sm btn-outline" type="button" data-acao="remover"' +
                                    ' data-id-perfil="' + id + '"' +
                                    ' data-id-funcionalidade="' + idF + '"' +
                                    ' data-nome-perfil="' + A.esc(p.nome) + '"' +
                                    ' data-nome-funcionalidade="' + A.esc(f.nome) + '"' +
                                    ' title="Remover funcionalidade" aria-label="Remover funcionalidade">' +
                                    A.icone('x') +
                                '</button>' +
                            '</div>'
                        );
                    }).join('')
                    : '<p class="text-sm text-muted mb-0">Sem funcionalidades associadas.</p>';

                return (
                    '<div class="card">' +
                        '<div class="card-head">' +
                            '<div>' +
                                '<h3>' + A.esc(p.nome) + '</h3>' +
                                (p.descricao ? '<p class="text-sm text-muted mb-0">' + A.esc(p.descricao) + '</p>' : '') +
                            '</div>' +
                            '<span class="badge badge-primary">' + pluralFuncionalidades(funcs.length) + '</span>' +
                        '</div>' +
                        '<div class="card-body">' + linhas + '</div>' +
                        '<div class="card-head" style="border-bottom:0;border-top:1px solid var(--line)">' +
                            '<button class="btn btn-sm btn-outline" type="button" data-acao="adicionar"' +
                                ' data-id-perfil="' + id + '" data-nome-perfil="' + A.esc(p.nome) + '">' +
                                A.icone('plus') + ' Adicionar funcionalidade' +
                            '</button>' +
                        '</div>' +
                    '</div>'
                );
            }).join(''));
        }

        function aplicarDados(d) {
            if (d && d.perfis) {
                estado.perfis = d.perfis || [];
                estado.funcionalidades = d.funcionalidades || [];
                render();
                return;
            }
            carregar();
        }

        function preencherCheckboxes() {
            if (estado.funcionalidades.length === 0) {
                $checkboxes.html('<p class="text-sm text-muted mb-0">Ainda não há funcionalidades no catálogo.</p>');
                return;
            }
            $checkboxes.html(estado.funcionalidades.map(function (f) {
                return (
                    '<label class="check">' +
                        '<input type="checkbox" name="funcionalidades" value="' + Number(f.id) + '">' +
                        '<span>' +
                            '<b>' + A.esc(f.nome) + '</b>' +
                            (f.descricao ? '<span class="text-xs text-muted" style="display:block">' + A.esc(f.descricao) + '</span>' : '') +
                        '</span>' +
                    '</label>'
                );
            }).join(''));
        }

        function carregar() {
            $lista.html(
                '<div class="span-all">' +
                    vazio('A carregar perfis…', 'Aguarde um momento.') +
                '</div>'
            );
            return A.get('perfil', 'listar').then(aplicarDados).catch(function (erro) {
                const mensagem = (erro && erro.mensagem) || 'Não foi possível carregar os perfis.';
                $lista.html('<div class="span-all">' + vazio('Não foi possível carregar os perfis', mensagem) + '</div>');
                A.toast(mensagem, 'error');
            });
        }

        $('#modal-novo-perfil').on('show.bs.modal', function () {
            if ($formNovo[0] && $formNovo[0].reset) $formNovo[0].reset();
            A.limparErros($formNovo);
            preencherCheckboxes();
        });

        $formNovo.on('submit', function (e) {
            e.preventDefault();
            const erros = A.validar($formNovo, [
                {
                    campo: 'nome',
                    obrigatorio: true,
                    maxLen: 80,
                    msgObrigatorio: 'Indique o nome do perfil.',
                    msg: 'Use no máximo 80 caracteres.'
                },
                {
                    campo: 'descricao',
                    maxLen: 255,
                    msg: 'Use no máximo 255 caracteres.'
                }
            ]);
            if (A.temErros(erros)) {
                A.mostrarErros($formNovo, erros);
                return;
            }
            A.limparErros($formNovo);

            const funcionalidades = $formNovo.find('input[name="funcionalidades"]:checked').map(function () {
                return Number(this.value);
            }).get();
            const $btn = $formNovo.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A criar…');
            A.post('perfil', 'criar', {
                nome: $.trim(String($formNovo.find('[name="nome"]').val() || '')),
                descricao: $.trim(String($formNovo.find('[name="descricao"]').val() || '')),
                funcionalidades: funcionalidades
            }).then(function (d) {
                A.botaoOcupado($btn, false);
                A.fecharModal('#modal-novo-perfil');
                aplicarDados(d);
                A.toast('Perfil criado com sucesso.', 'success');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($formNovo, erro);
            });
        });

        $lista.on('click', '[data-acao="adicionar"]', function () {
            const idPerfil = Number($(this).data('id-perfil'));
            const perfil = estado.perfis.filter(function (p) { return Number(p.id) === idPerfil; })[0];
            if (!perfil) return;

            if ($formAdd[0] && $formAdd[0].reset) $formAdd[0].reset();
            A.limparErros($formAdd);
            $formAdd.find('[name="idPerfil"]').val(idPerfil);
            $('#add-funcionalidade-perfil').text(perfil.nome);

            const associadas = {};
            (perfil.funcionalidades || []).forEach(function (f) {
                associadas[Number(f.id)] = true;
            });
            const opcoes = estado.funcionalidades.filter(function (f) {
                return !associadas[Number(f.id)];
            });
            $selectFunc.html(
                '<option value="">— Escolha uma funcionalidade —</option>' +
                opcoes.map(function (f) {
                    return '<option value="' + Number(f.id) + '">' + A.esc(f.nome) + '</option>';
                }).join('')
            );
            $selectFunc.prop('disabled', opcoes.length === 0);
            A.abrirModal('#modal-add-funcionalidade');
        });

        $formAdd.on('change', '[name="idFuncionalidade"]', function () {
            if ($(this).val()) $formAdd.find('[name="nomeFuncionalidade"]').val('');
        });

        $formAdd.on('input', '[name="nomeFuncionalidade"]', function () {
            if ($.trim(String($(this).val() || ''))) $formAdd.find('[name="idFuncionalidade"]').val('');
        });

        $formAdd.on('submit', function (e) {
            e.preventDefault();
            const idPerfil = Number($formAdd.find('[name="idPerfil"]').val() || 0) || 0;
            const idFunc = Number($formAdd.find('[name="idFuncionalidade"]').val() || 0) || 0;
            const nomeNova = $.trim(String($formAdd.find('[name="nomeFuncionalidade"]').val() || ''));
            const descNova = $.trim(String($formAdd.find('[name="descricaoFuncionalidade"]').val() || ''));

            const erros = {};
            if (!idFunc && !nomeNova) {
                erros.idFuncionalidade = 'Escolha uma funcionalidade existente ou indique o nome de uma nova.';
            }
            if (nomeNova.length > 100) {
                erros.nomeFuncionalidade = 'Use no máximo 100 caracteres.';
            }
            if (descNova.length > 255) {
                erros.descricaoFuncionalidade = 'Use no máximo 255 caracteres.';
            }
            if (A.temErros(erros)) {
                A.mostrarErros($formAdd, erros);
                return;
            }
            A.limparErros($formAdd);

            const $btn = $formAdd.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A adicionar…');
            A.post('perfil', 'adicionarFuncionalidade', {
                idPerfil: idPerfil,
                idFuncionalidade: idFunc,
                nomeFuncionalidade: nomeNova,
                descricaoFuncionalidade: descNova
            }).then(function (d) {
                A.botaoOcupado($btn, false);
                A.fecharModal('#modal-add-funcionalidade');
                aplicarDados(d);
                A.toast('Funcionalidade adicionada ao perfil.', 'success');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($formAdd, erro);
            });
        });

        $lista.on('click', '[data-acao="remover"]', function () {
            const $btn = $(this);
            const idPerfil = Number($btn.attr('data-id-perfil'));
            const idFuncionalidade = Number($btn.attr('data-id-funcionalidade'));
            const nomePerfil = $btn.attr('data-nome-perfil') || '';
            const nomeFuncionalidade = $btn.attr('data-nome-funcionalidade') || '';

            A.confirmar(
                'Remover «' + nomeFuncionalidade + '» do perfil ' + nomePerfil + '?',
                'Remover funcionalidade',
                'Remover'
            ).then(function (confirmado) {
                if (!confirmado) return;
                $btn.prop('disabled', true);
                A.post('perfil', 'removerFuncionalidade', {
                    idPerfil: idPerfil,
                    idFuncionalidade: idFuncionalidade
                }).then(function (d) {
                    aplicarDados(d);
                    A.toast('Funcionalidade removida do perfil.', 'success');
                }).catch(function (erro) {
                    $btn.prop('disabled', false);
                    A.toast((erro && erro.mensagem) || 'Não foi possível remover a funcionalidade.', 'error');
                });
            });
        });

        carregar();
    }

    /* =========================================================
       Arranque
       ========================================================= */

    $(function () {
        const pagina = $('body').data('page');
        A.iniciarLayout().then(function (sessao) {
            if (!sessao) return;

            if (pagina === 'admin-pendentes') iniciarPendentes();
            else if (pagina === 'admin-publicadas') iniciarPublicadas();
            else if (pagina === 'admin-validar') iniciarValidar();
            else if (pagina === 'admin-utilizadores') iniciarUtilizadores();
            else if (pagina === 'admin-relatorios') iniciarRelatorios();
            else if (pagina === 'admin-perfis') iniciarPerfis();
        });
    });
})(jQuery);
