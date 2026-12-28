/* =========================================================
   Apoia — Páginas públicas (HTML + Bootstrap 5 + jQuery)
   index.html, explorar.html, campanha.html
   ========================================================= */
(function ($) {
    'use strict';

    const A = window.Apoia;
    const estado = { campanha: null };

    /* ---------- Auxiliares ---------- */

    function textoComQuebras(texto) {
        return A.esc(texto).replace(/\r\n|\r|\n/g, '<br>');
    }

    function vazio(titulo, texto) {
        return '<div class="empty span-all"><b>' + A.esc(titulo) + '</b>' + A.esc(texto || '') + '</div>';
    }

    function renderCartoes(seletor, lista, opcoes, tituloVazio, textoVazio) {
        const $alvo = $(seletor);
        if (!lista || lista.length === 0) {
            $alvo.html(vazio(tituloVazio, textoVazio));
            return;
        }
        $alvo.html(lista.map(function (c) {
            return A.cartaoCampanha(c, opcoes || {});
        }).join(''));
    }

    /* ---------- Página inicial ---------- */

    function renderHero(c) {
        const $alvo = $('#hero-campanha');
        if (!c) {
            $alvo.html(vazio('Ainda não há campanhas publicadas', 'Submeta a primeira campanha para validação.'));
            return;
        }

        const categoria = c.categoria && c.categoria.nome ? c.categoria.nome : 'Campanha';
        const link = 'campanha.html?id=' + encodeURIComponent(c.id);
        const foto = c.foto ? A.url(c.foto) : null;
        const estilo = 'display:block;border-radius:14px;' + (foto
            ? "background-image:url('" + A.esc(foto) + "');background-size:cover;background-position:center;"
            : '');
        const pct = Number(c.percentagem) || 0;

        $alvo.html(
            '<a href="' + link + '" class="campaign-thumb thumb-' + (c.thumb || 1) + (foto ? ' tem-foto' : '') + '" style="' + estilo + '" aria-label="' + A.esc(c.titulo) + '">' +
                '<span class="badge badge-glass">' + A.icone('heart') + 'Em destaque</span>' +
            '</a>' +
            '<div class="mt-16 flex-between gap-12">' +
                '<div>' +
                    '<small class="text-muted">' + A.esc(categoria) + '</small>' +
                    '<h3 style="margin:2px 0 0;font-size:1.05rem"><a href="' + link + '">' + A.esc(c.titulo) + '</a></h3>' +
                '</div>' +
            '</div>' +
            '<div class="mini-progress">' +
                '<div class="progress-row mt-8">' +
                    '<span><b>' + A.mt(c.valorArrecadado) + '</b> de ' + A.mt(c.metaFinanceira) + '</span>' +
                    '<b>' + pct + '%</b>' +
                '</div>' +
                '<div class="progress"><span style="width:' + pct + '%"></span></div>' +
                '<div class="campaign-meta mt-8">' +
                    '<span>' + A.icone('users') + ' ' + A.numero(c.apoiadores) + ' apoiadores</span>' +
                    '<span>•</span>' +
                    '<span>' + A.esc(c.prazo) + '</span>' +
                '</div>' +
            '</div>'
        );
    }

    function iniciarIndex() {
        A.get('campanha', 'home').then(function (d) {
            const est = d.estatisticas || {};
            $('#stat-arrecadado').text(A.mt(est.totalArrecadado));
            $('#stat-campanhas').text(A.numero(est.campanhas));
            $('#stat-apoiadores').text(A.numero(est.apoiadores));

            renderHero(d.hero);
            renderCartoes('#grelha-destaques', d.destaques || [], { destaque: true },
                'Nenhuma campanha em destaque', 'As campanhas aprovadas aparecem aqui.');
            renderCartoes('#grelha-recentes', d.recentes || [], {},
                'Ainda não há campanhas publicadas', 'Novas campanhas aparecem aqui.');

            const chips = (d.categorias || []).map(function (c) {
                return '<a class="chip" href="explorar.html?cat=' + encodeURIComponent(c.id) + '">' + A.esc(c.nome) + '</a>';
            });
            $('#chips-categorias').html(chips.join(''));
        }).catch(function (erro) {
            $('#hero-campanha').html(vazio('Não foi possível carregar as campanhas', 'Tente recarregar a página.'));
            $('#grelha-destaques').html(vazio('Não foi possível carregar as campanhas', 'Tente recarregar a página.'));
            $('#grelha-recentes').html(vazio('Não foi possível carregar as campanhas', 'Tente recarregar a página.'));
            A.toast((erro && erro.mensagem) || 'Não foi possível carregar as campanhas.', 'error');
        });
    }

    /* ---------- Explorar campanhas ---------- */

    function iniciarExplorar() {
        let q = $.trim(A.parametro('q') || '');
        const cat = parseInt(A.parametro('cat') || '0', 10) || 0;
        let ordem = A.parametro('ordem') || 'recentes';
        if (['recentes', 'financiadas', 'prazo', 'meta'].indexOf(ordem) === -1) {
            ordem = 'recentes';
        }

        $('#explorar-q').val(q);
        $('#explorar-cat').val(cat > 0 ? cat : '');
        $('#explorar-ordem').val(ordem);
        $('#ordem-q').val(q);
        $('#ordem-cat').val(cat > 0 ? cat : '');
        $('#filtro-ordem').val(ordem);

        $('#form-explorar').on('submit', function () {
            const limpo = $.trim($('#explorar-q').val());
            if (limpo === '') {
                /* Sem pesquisa: remove o campo para não sujar o URL. */
                $('#explorar-q').prop('disabled', true);
            } else {
                $('#explorar-q').val(limpo);
            }
        });

        $('#filtro-ordem').on('change', function () {
            $('#form-ordem').trigger('submit');
        });

        function urlExplorar(novaCat) {
            const partes = [];
            if (q !== '') partes.push('q=' + encodeURIComponent(q));
            if (novaCat > 0) partes.push('cat=' + encodeURIComponent(novaCat));
            if (ordem !== 'recentes') partes.push('ordem=' + encodeURIComponent(ordem));
            return 'explorar.html' + (partes.length ? '?' + partes.join('&') : '');
        }

        A.get('campanha', 'listar', { q: q, cat: cat, ordem: ordem }).then(function (d) {
            const total = Number(d.total) || 0;
            const lista = d.campanhas || [];

            $('#explorar-total').html(
                '<span>' + total + ' ' + (total === 1 ? 'campanha' : 'campanhas') + '</span>' +
                (q !== '' ? ' <span>para “' + A.esc(q) + '”</span>' : '')
            );

            const chips = [
                '<a class="chip' + (cat === 0 ? ' is-active' : '') + '" href="' + urlExplorar(0) + '">Todas</a>'
            ];
            (d.categorias || []).forEach(function (c) {
                chips.push(
                    '<a class="chip' + (cat === Number(c.id) ? ' is-active' : '') + '" href="' + urlExplorar(Number(c.id)) + '">' +
                    A.esc(c.nome) + '</a>'
                );
            });
            $('#explorar-chips').html(chips.join(''));

            renderCartoes('#grelha-explorar', lista, {},
                'Nenhuma campanha encontrada', 'Tente outra pesquisa ou remova os filtros aplicados.');
        }).catch(function (erro) {
            $('#explorar-total').text('Não foi possível carregar as campanhas.');
            $('#grelha-explorar').html(vazio('Não foi possível carregar as campanhas', 'Tente recarregar a página.'));
            A.toast((erro && erro.mensagem) || 'Não foi possível carregar as campanhas.', 'error');
        });
    }

    /* ---------- Detalhe da campanha ---------- */

    function mostrarErroCampanha(mensagem) {
        $('#campanha-carregando').addClass('oculto');
        $('#campanha-conteudo').addClass('oculto');
        $('#campanha-erro-texto').text(mensagem || 'A campanha indicada não existe ou ainda não foi publicada.');
        $('#campanha-erro').removeClass('oculto');
    }

    function renderCampanha(c) {
        estado.campanha = c;

        $('#campanha-carregando').addClass('oculto');
        $('#campanha-erro').addClass('oculto');
        $('#campanha-conteudo').removeClass('oculto');

        const categoria = c.categoria && c.categoria.nome ? c.categoria.nome : 'Campanha';
        const criador = c.criador || { nome: 'Criador', email: '', iniciais: '?' };
        const foto = c.foto ? A.url(c.foto) : null;
        const pct = Number(c.percentagem) || 0;
        const gasto = Number(c.totalUtilizado) || 0;
        const recebido = Number(c.valorArrecadado) || 0;
        const execucao = recebido > 0 ? Math.round((gasto / recebido) * 100) : 0;

        document.title = c.titulo + ' — Apoia';

        $('#campanha-crumbs').html(
            '<a href="index.html">Início</a> / <a href="explorar.html">Campanhas</a> / <span>' + A.esc(categoria) + '</span>'
        );

        const $cover = $('#campanha-cover');
        $cover.attr('class', 'detail-cover thumb-' + (c.thumb || 1) + (foto ? ' tem-foto' : ''));
        if (foto) $cover.css('background-image', 'url("' + foto.replace(/"/g, '\\"') + '")');
        else $cover.css('background-image', '');

        $('#campanha-cover-tags').html(
            '<span class="badge badge-glass">' + A.icone(A.categoriaIcone(categoria)) + A.esc(categoria) + '</span>' +
            A.badgeEstado(c.estado)
        );

        if (c.estado === 'suspensa') {
            const suspensao = (c.historico || []).filter(function (h) { return h.decisao === 'suspensa'; })[0];
            $('#campanha-aviso').html(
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
        } else if (c.estado === 'encerrada') {
            const atingida = !!c.metaAtingida;
            $('#campanha-aviso').html(
                '<div class="alert ' + (atingida ? 'alert-success' : 'alert-warning') + '">' +
                    A.icone(atingida ? 'check' : 'alert') +
                    '<div>' +
                        '<b>Campanha encerrada — ' + (atingida ? 'meta atingida' : 'meta não atingida') + '</b>' +
                        'As doações estão encerradas. Foram arrecadados ' + A.mt(c.valorArrecadado) +
                        ' de ' + A.mt(c.metaFinanceira) + '.' +
                        (atingida
                            ? ''
                            : ' O valor arrecadado fica com o criador; as doações não são reembolsadas.') +
                    '</div>' +
                '</div>'
            );
        } else {
            $('#campanha-aviso').empty();
        }

        $('#campanha-titulo').text(c.titulo);
        $('#campanha-resumo').text(A.resumir(c.descricao, 260));

        $('#campanha-criador').html(
            '<span class="avatar lg">' + A.esc(criador.iniciais) + '</span>' +
            '<div><b>' + A.esc(criador.nome) + '</b>' +
            '<div class="text-sm text-muted">' + A.esc(criador.email) + ' · criador</div></div>'
        );

        $('#campanha-badges').html(
            '<span class="badge badge-primary">' + A.icone('calendar') + ' Início ' + A.dataCurta(c.dataInicio) + '</span>' +
            '<span class="badge badge-dark">' + A.icone('clock') + ' ' + A.esc(c.prazo) + '</span>'
        );

        /* Descrição */
        $('#painel-descricao').html(textoComQuebras(c.descricao));

        /* Documentos */
        const anexos = c.anexos || [];
        if (anexos.length === 0) {
            $('#painel-documentos').html('<p class="text-muted text-sm mb-0">Esta campanha ainda não tem documentos anexados.</p>');
        } else {
            $('#painel-documentos').html(anexos.map(function (anexo) {
                return '<div class="flex-between gap-12 list-row">' +
                    '<span class="flex gap-8">' + A.icone('file') + '<span>' + A.esc(anexo.nomeFicheiro) + '</span></span>' +
                    '<a class="btn btn-sm btn-outline" href="' + A.esc(A.url(anexo.caminho)) + '" target="_blank" rel="noopener">' +
                        A.icone('download') + 'Abrir</a>' +
                    '</div>';
            }).join(''));
        }

        /* Contribuições */
        const doacoes = c.doacoes || [];
        if (doacoes.length === 0) {
            $('#painel-contribuicoes').html('<p class="text-muted text-sm">Ainda não existem contribuições para esta campanha.</p>');
        } else {
            $('#painel-contribuicoes').html(doacoes.map(function (d) {
                const anonima = !!d.anonima;
                const doador = d.doador || {};
                const nome = doador.nome || (anonima ? 'Apoiador anónimo' : 'Apoiador');
                const iniciais = anonima ? '?' : (doador.iniciais || '?');
                return '<div class="donor">' +
                    '<span class="avatar' + (anonima ? ' amber' : '') + '">' + A.esc(iniciais) + '</span>' +
                    '<div class="donor-info"><b>' + A.esc(nome) + '</b><span>' + A.dataCurta(d.data) + '</span></div>' +
                    '<span class="amount">' + A.mt(d.valor) + '</span>' +
                    '</div>';
            }).join(''));
        }

        /* Prestação de contas */
        $('#painel-contas-stats').html(
            '<div class="stat"><div class="stat-label">Recebido</div><div class="stat-value">' + A.mt(recebido) + '</div>' +
                '<span class="stat-icon">' + A.icone('wallet') + '</span></div>' +
            '<div class="stat"><div class="stat-label">Gasto</div><div class="stat-value">' + A.mt(gasto) + '</div>' +
                '<span class="stat-icon amber">' + A.icone('file') + '</span></div>' +
            '<div class="stat"><div class="stat-label">Saldo</div><div class="stat-value">' + A.mt(recebido - gasto) + '</div>' +
                '<span class="stat-icon blue">' + A.icone('target') + '</span></div>' +
            '<div class="stat"><div class="stat-label">Execução</div><div class="stat-value">' + execucao + '%</div>' +
                '<span class="stat-icon rose">' + A.icone('chart') + '</span></div>'
        );

        const prestacoes = c.prestacoes || [];
        if (prestacoes.length === 0) {
            $('#painel-contas-tabela').html(
                '<tr><td colspan="4"><div class="empty"><b>Sem despesas registadas</b>O criador ainda não publicou despesas.</div></td></tr>'
            );
        } else {
            $('#painel-contas-tabela').html(prestacoes.map(function (p) {
                const comprovativos = (p.anexos || []).map(function (anexo) {
                    return '<a class="badge badge-success" href="' + A.esc(A.url(anexo.caminho)) + '" target="_blank" rel="noopener">' +
                        A.icone('file') + A.esc(anexo.nomeFicheiro) + '</a>';
                }).join(' ');

                return '<tr>' +
                    '<td>' + A.esc(p.descricao) + '</td>' +
                    '<td>' + A.mt2(p.valorUtilizado) + '</td>' +
                    '<td>' + A.dataCurta(p.data) + '</td>' +
                    '<td>' + (comprovativos || '<span class="text-muted">—</span>') + '</td>' +
                    '</tr>';
            }).join(''));
        }

        /* Cartão de doação */
        let cartaoDoar =
            '<div class="progress-row"><span><b>' + A.mt(recebido) + '</b></span><b>' + pct + '%</b></div>' +
            '<div class="progress"><span style="width:' + pct + '%"></span></div>' +
            '<p class="text-sm text-muted mt-8 mb-0">arrecadados de <b>' + A.mt(c.metaFinanceira) + '</b> · faltam <b>' + A.mt(c.falta) + '</b></p>' +
            '<div class="flex gap-24 mt-16 text-sm">' +
                '<div><b>' + A.numero(c.apoiadores) + '</b><div class="text-muted">apoiadores</div></div>' +
                '<div><b>' + A.esc(c.prazo) + '</b><div class="text-muted">' + A.dataLonga(c.dataLimite) + '</div></div>' +
            '</div>';

        if (c.aceitaDoacoes) {
            cartaoDoar += '<button class="btn btn-primary btn-lg btn-block mt-24" type="button" id="btn-contribuir">Contribuir agora</button>';
        } else {
            let texto = 'Doações encerradas';
            if (c.estado === 'aprovada') texto = 'Prazo terminado';
            else if (c.estado === 'suspensa') texto = 'Campanha suspensa';
            cartaoDoar += '<button class="btn btn-outline btn-lg btn-block mt-24" type="button" disabled>' + texto + '</button>';
        }
        $('#cartao-doar').html(cartaoDoar);

        $('#btn-contribuir').on('click', abrirModalDoar);

        /* Métodos aceites */
        const metodos = c.metodos || [];
        $('#campanha-metodos').html(metodos.length === 0
            ? '<span class="text-sm text-muted">Sem métodos definidos.</span>'
            : metodos.map(function (m) {
                return '<span class="badge badge-dark">' + A.esc(m.nome) + '</span>';
            }).join(''));

        /* Acções de gestão (criador / administrador) */
        const p = c.permissoes || {};
        const botoes = [];
        if (p.podeEditar) {
            botoes.push('<a class="btn btn-outline btn-block mt-8" href="editar-campanha.html?id=' + encodeURIComponent(c.id) + '">' +
                A.icone('edit') + ' Editar campanha</a>');
        }
        if (p.podeValidar) {
            botoes.push('<a class="btn btn-success btn-block mt-8" href="' + A.appUrl('admin/validar.html?id=' + encodeURIComponent(c.id)) + '">' +
                A.icone('shield') + ' Analisar campanha</a>');
        }
        if (p.podeSuspender) {
            botoes.push('<a class="btn btn-outline btn-block mt-8" href="' + A.appUrl('admin/validar.html?id=' + encodeURIComponent(c.id)) + '">' +
                A.icone('lock') + ' Analisar / suspender</a>');
        }
        if (p.podeGerirContas) {
            botoes.push('<a class="btn btn-outline btn-block mt-8" href="prestacao-contas.html?campanha=' + encodeURIComponent(c.id) + '">' +
                A.icone('file') + ' Prestação de contas</a>');
        }
        if (p.podeEncerrar) {
            botoes.push('<button class="btn btn-outline btn-block mt-8" type="button" id="btn-encerrar-campanha">' +
                A.icone('lock') + ' Encerrar campanha</button>');
        }

        const $acoes = $('#cartao-acoes');
        if (botoes.length > 0) {
            $acoes.removeClass('oculto').html('<h4 class="mb-8">Gestão</h4>' + botoes.join(''));
            $('#btn-encerrar-campanha').on('click', encerrarCampanha);
        } else {
            $acoes.addClass('oculto').empty();
        }

        /* Relacionadas */
        renderCartoes('#grelha-relacionadas', c.relacionadas || [], {},
            'Sem campanhas relacionadas', 'Não existem outras campanhas publicadas.');
    }

    function abrirModalDoar() {
        const c = estado.campanha;
        if (!c) return;

        const u = A.utilizador;
        const $conteudo = $('#modal-doar-conteudo');
        const cabecalho =
            '<div class="modal-header">' +
                '<div>' +
                    '<h3 class="modal-title" id="modal-doar-titulo">Contribuir para esta campanha</h3>' +
                    '<p class="text-sm text-muted mb-0">Escolha um valor ou indique outro montante.</p>' +
                '</div>' +
                '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>' +
            '</div>';

        if (!u) {
            const next = encodeURIComponent('campanha.html?id=' + c.id);
            $conteudo.html(
                cabecalho +
                '<div class="modal-body">' +
                    '<div class="alert alert-warning">' + A.icone('lock') +
                        '<div><b>Precisa de iniciar sessão</b>Entre com uma conta de apoiador para contribuir.</div>' +
                    '</div>' +
                    '<a class="btn btn-primary btn-block" href="entrar.html?next=' + next + '">Entrar</a>' +
                '</div>'
            );
        } else if (u.tipo !== 'apoiador') {
            $conteudo.html(
                cabecalho +
                '<div class="modal-body">' +
                    '<div class="alert alert-info">' + A.icone('alert') +
                        '<div><b>Perfil sem permissão</b>Apenas contas de apoiador podem registar doações.</div>' +
                    '</div>' +
                '</div>'
            );
        } else {
            const opcoes = (c.metodos || []).map(function (m) {
                return '<option value="' + Number(m.id) + '">' + A.esc(m.nome) + '</option>';
            }).join('');
            const rapidos = [200, 500, 1000, 2500, 5000, 10000].map(function (valor) {
                return '<button type="button" data-valor="' + valor + '">' + A.numero(valor) + '</button>';
            }).join('');

            $conteudo.html(
                cabecalho +
                '<form id="form-doar" novalidate>' +
                    '<div class="modal-body">' +
                        '<div class="donate-amounts" id="doar-montantes">' + rapidos + '</div>' +
                        '<div class="field">' +
                            '<label for="doar-valor">Montante (MT) <span class="req">*</span></label>' +
                            '<div class="input-group">' +
                                '<input class="input" id="doar-valor" name="valor" type="number" min="50" step="50" placeholder="500">' +
                                '<span class="addon">MT</span>' +
                            '</div>' +
                        '</div>' +
                        '<div class="field">' +
                            '<label for="doar-metodo">Método de pagamento <span class="req">*</span></label>' +
                            '<select class="select" id="doar-metodo" name="idMetodoPagamento">' + opcoes + '</select>' +
                        '</div>' +
                        '<label class="check mt-8">' +
                            '<input type="checkbox" name="anonima" value="1">' +
                            '<span>Quero que a minha doação apareça como anónima.</span>' +
                        '</label>' +
                    '</div>' +
                    '<div class="modal-footer">' +
                        '<button class="btn btn-outline" type="button" data-bs-dismiss="modal">Cancelar</button>' +
                        '<button class="btn btn-primary" type="submit">Confirmar doação</button>' +
                    '</div>' +
                '</form>'
            );

            $conteudo.find('#doar-montantes button').on('click', function () {
                $conteudo.find('#doar-montantes button').removeClass('is-active');
                $(this).addClass('is-active');
                const $campo = $conteudo.find('#doar-valor');
                $campo.val($(this).data('valor')).removeClass('campo-invalido');
                $campo.closest('.field').find('.campo-erro').remove();
            });

            $conteudo.find('#form-doar').on('submit', submeterDoacao);
        }

        A.abrirModal('#modal-doar');
    }

    function submeterDoacao(e) {
        e.preventDefault();
        const $form = $(this);
        const c = estado.campanha;
        if (!c) return;

        const erros = A.validar($form, [
            {
                campo: 'valor',
                obrigatorio: true,
                msgObrigatorio: 'Indique o montante da doação.',
                validar: function (valor) {
                    const numero = Number(valor);
                    if (!isFinite(numero) || numero < 50) return 'O valor mínimo da doação é 50 MT.';
                    return '';
                }
            },
            {
                campo: 'idMetodoPagamento',
                obrigatorio: true,
                msgObrigatorio: 'Escolha um método de pagamento.'
            }
        ]);

        if (A.temErros(erros)) {
            A.mostrarErros($form, erros, 'Verifique os dados da doação.');
            return;
        }

        const dados = {
            idCampanha: c.id,
            idMetodoPagamento: parseInt($form.find('[name="idMetodoPagamento"]').val(), 10) || 0,
            valor: Number($form.find('[name="valor"]').val()),
            anonima: $form.find('[name="anonima"]').is(':checked')
        };
        const $btn = $form.find('button[type="submit"]');
        A.botaoOcupado($btn, true, 'A registar…');

        A.post('doacao', 'criar', dados).then(function () {
            A.fecharModal('#modal-doar');
            A.toast('Doação registada com sucesso. Obrigado pelo seu apoio.', 'success');

            /* Mostrar a aba das contribuições actualizada. */
            $('.tabs .tab').removeClass('is-active').filter('[data-tab="contribuicoes"]').addClass('is-active');
            $('.tab-panel').removeClass('is-active').filter('[data-panel="contribuicoes"]').addClass('is-active');

            return A.get('campanha', 'ver', { id: c.id }).then(function (actualizada) {
                renderCampanha(actualizada);
                $('.tabs .tab').removeClass('is-active').filter('[data-tab="contribuicoes"]').addClass('is-active');
                $('.tab-panel').removeClass('is-active').filter('[data-panel="contribuicoes"]').addClass('is-active');
            }).catch(function () { /* a doação já foi registada */ });
        }).catch(function (erro) {
            A.botaoOcupado($btn, false);
            A.mostrarErroApi($form, erro);
        });
    }

    function encerrarCampanha() {
        const c = estado.campanha;
        if (!c) return;
        const $btn = $('#btn-encerrar-campanha');

        A.confirmar('Encerrar a campanha «' + c.titulo + '»? Deixa de receber doações.', 'Encerrar campanha', 'Encerrar').then(function (sim) {
            if (!sim) return;
            A.botaoOcupado($btn, true, 'A encerrar…');
            A.post('campanha', 'encerrar', { id: c.id }).then(function () {
                A.irPara('campanha.html?id=' + encodeURIComponent(c.id), 'A campanha «' + c.titulo + '» foi encerrada.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.toast((erro && erro.mensagem) || 'Não foi possível encerrar a campanha.', 'error');
            });
        });
    }

    function carregarCampanha(id) {
        A.get('campanha', 'ver', { id: id }).then(function (c) {
            renderCampanha(c);
        }).catch(function (erro) {
            if (erro && erro.status === 0) {
                mostrarErroCampanha('Não foi possível ligar ao servidor. Tente recarregar a página.');
                A.toast(erro.mensagem || 'Não foi possível ligar ao servidor.', 'error');
            } else {
                mostrarErroCampanha('A campanha indicada não existe ou ainda não foi publicada.');
            }
        });
    }

    function iniciarCampanha() {
        const id = parseInt(A.parametro('id') || '0', 10) || 0;
        if (id <= 0) {
            mostrarErroCampanha('A campanha indicada não existe ou ainda não foi publicada.');
            return;
        }
        carregarCampanha(id);
    }

    /* ---------- Arranque ---------- */

    $(function () {
        const pagina = $('body').data('page');
        A.iniciarLayout().then(function (sessao) {
            if (!sessao) return;
            if (pagina === 'explorar') iniciarExplorar();
            else if (pagina === 'campanha') iniciarCampanha();
            else iniciarIndex();
        });
    });
})(jQuery);
