/* =========================================================
   Apoia — Área autenticada (HTML + Bootstrap 5 + jQuery)
   painel.html, nova-campanha.html, editar-campanha.html,
   minhas-doacoes.html, perfil.html, prestacao-contas.html, recibo.html
   ========================================================= */
(function ($) {
    'use strict';

    const A = window.Apoia;

    /* ---------- Auxiliares ---------- */

    function vazio(titulo, texto) {
        return '<div class="empty"><b>' + A.esc(titulo) + '</b>' + A.esc(texto || '') + '</div>';
    }

    function stat(label, valor, nota, icone, classe) {
        return (
            '<div class="stat">' +
                '<div class="stat-label">' + A.esc(label) + '</div>' +
                '<div class="stat-value">' + A.esc(valor) + '</div>' +
                '<div class="stat-note">' + A.esc(nota) + '</div>' +
                '<span class="stat-icon' + (classe ? ' ' + classe : '') + '">' + A.icone(icone) + '</span>' +
            '</div>'
        );
    }

    function capitalizar(texto) {
        const s = String(texto || '');
        return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
    }

    function perfilTexto(tipo) {
        if (tipo === 'administrador') return 'Administrador';
        if (tipo === 'criador') return 'Criador';
        return 'Apoiador';
    }

    function dataHoraTexto(valor) {
        if (!valor) return '—';
        const texto = String(valor).trim();
        const m = texto.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/);
        if (!m) return A.dataCurta(valor);
        /* A API guarda os horários em Africa/Maputo (UTC+2); mostrar na hora local do dispositivo. */
        const data = new Date(m[1] + '-' + m[2] + '-' + m[3] + 'T' + m[4] + ':' + m[5] + ':' + (m[6] || '00') + '+02:00');
        if (isNaN(data.getTime())) return A.dataCurta(valor);
        const dois = function (n) { return String(n).padStart(2, '0'); };
        return dois(data.getDate()) + '/' + dois(data.getMonth() + 1) + '/' + data.getFullYear() +
            ' às ' + dois(data.getHours()) + ':' + dois(data.getMinutes());
    }

    /* =========================================================
       Painel do criador
       ========================================================= */

    function iniciarPainel() {
        const estado = { lista: [], filtro: 'todas' };
        const $tbody = $('#tabela-minhas');

        function linha(c) {
            const id = Number(c.id);
            const foto = c.foto ? A.url(c.foto) : null;
            const thumb = Number(c.thumb) || 1;
            const estiloThumb = 'width:56px;height:56px;min-height:0;flex:none;border-radius:10px' +
                (foto ? ";background-image:url('" + A.esc(foto) + "');background-size:cover;background-position:center" : '');
            const pct = Number(c.percentagem) || A.pct(c.valorArrecadado, c.metaFinanceira);

            let acoes = '<a class="btn btn-sm btn-outline" href="campanha.html?id=' + id + '">' + A.icone('eye') + 'Ver</a>';
            if (c.estado === 'pendente' || c.estado === 'rejeitada') {
                acoes += '<a class="btn btn-sm btn-outline" href="editar-campanha.html?id=' + id + '">' + A.icone('edit') + 'Corrigir</a>';
            }
            if (c.estado === 'aprovada' || c.estado === 'encerrada') {
                acoes += '<a class="btn btn-sm btn-outline" href="prestacao-contas.html?campanha=' + id + '">' + A.icone('file') + 'Contas</a>';
            }
            if (c.estado === 'aprovada') {
                acoes += '<button class="btn btn-sm btn-outline" type="button" data-encerrar="' + id + '" data-titulo="' + A.esc(c.titulo) + '">' + A.icone('lock') + 'Encerrar</button>';
            }

            return (
                '<tr data-estado="' + A.esc(c.estado) + '">' +
                    '<td>' +
                        '<div class="flex gap-12">' +
                            '<div class="campaign-thumb thumb-' + thumb + (foto ? ' tem-foto' : '') + '" style="' + estiloThumb + '"></div>' +
                            '<div class="campanha-info">' +
                                '<b><a href="campanha.html?id=' + id + '">' + A.esc(c.titulo) + '</a></b>' +
                                '<div class="text-sm text-muted">' + A.esc(A.resumir(c.descricao, 70)) + '</div>' +
                            '</div>' +
                        '</div>' +
                    '</td>' +
                    '<td>' + A.badgeEstado(c.estado) + '</td>' +
                    '<td>' +
                        '<div class="progress-row"><span class="text-sm">' + A.mt(c.valorArrecadado) + '</span><b>' + pct + '%</b></div>' +
                        '<div class="progress thin"><span style="width:' + pct + '%"></span></div>' +
                        '<div class="text-xs text-muted mt-8">de ' + A.mt(c.metaFinanceira) +
                            (c.estado === 'encerrada'
                                ? ' · ' + (c.metaAtingida ? 'Meta atingida' : 'Meta não atingida')
                                : '') +
                        '</div>' +
                    '</td>' +
                    '<td>' + A.numero(c.apoiadores) + '</td>' +
                    '<td class="text-right">' +
                        '<div class="flex gap-8 actions-end acoes-campanha">' + acoes + '</div>' +
                    '</td>' +
                '</tr>'
            );
        }

        function renderTabela() {
            if (estado.lista.length === 0) {
                $tbody.html('<tr><td colspan="5">' + vazio('Ainda não criou campanhas', 'Submeta a primeira campanha para validação.') + '</td></tr>');
                return;
            }
            const filtradas = estado.filtro === 'todas'
                ? estado.lista
                : estado.lista.filter(function (c) { return c.estado === estado.filtro; });

            if (filtradas.length === 0) {
                $tbody.html('<tr><td colspan="5">' + vazio('Sem campanhas neste estado', 'Escolha outro separador para ver as restantes campanhas.') + '</td></tr>');
                return;
            }
            $tbody.html(filtradas.map(linha).join(''));
        }

        $('[data-filtro]').on('click', function () {
            $('[data-filtro]').removeClass('is-active');
            $(this).addClass('is-active');
            estado.filtro = String($(this).data('filtro') || 'todas');
            renderTabela();
        });

        $tbody.on('click', '[data-encerrar]', function () {
            const $btn = $(this);
            const id = parseInt($btn.attr('data-encerrar'), 10) || 0;
            const titulo = $btn.attr('data-titulo') || '';
            A.confirmar('Encerrar esta campanha? Deixa de receber doações.', 'Encerrar campanha', 'Encerrar').then(function (sim) {
                if (!sim) return;
                A.botaoOcupado($btn, true, 'A encerrar…');
                A.post('campanha', 'encerrar', { id: id }).then(function () {
                    A.irPara('painel.html', 'A campanha «' + titulo + '» foi encerrada.');
                }).catch(function (erro) {
                    A.botaoOcupado($btn, false);
                    A.toast((erro && erro.mensagem) || 'Não foi possível encerrar a campanha.', 'error');
                });
            });
        });

        A.get('campanha', 'minhas').then(function (d) {
            const est = d.estatisticas || {};
            $('#stat-arrecadado').text(A.mt(est.totalArrecadado));
            $('#stat-total').text(A.numero(est.total));
            $('#stat-total-nota').text((Number(est.pendentes) || 0) + ' à espera de validação');
            $('#stat-activas').text(A.numero(est.activas));
            $('#stat-apoiadores').text(A.numero(est.apoiadores));
            estado.lista = d.campanhas || [];
            renderTabela();
        }).catch(function (erro) {
            $tbody.html('<tr><td colspan="5">' + vazio('Não foi possível carregar as campanhas', (erro && erro.mensagem) || 'Tente recarregar a página.') + '</td></tr>');
            A.toast((erro && erro.mensagem) || 'Não foi possível carregar as campanhas.', 'error');
        });
    }

    /* =========================================================
       Formulários de campanha (nova / editar)
       ========================================================= */

    function configurarFormCampanha() {
        const $form = $('#form-campanha');
        const CHECKLIST_ITENS = [
            'Título, descrição, categoria e província preenchidos e coerentes',
            'Meta financeira definida',
            'Data limite definida',
            'Documento de suporte anexado',
            'Sem título duplicado nem elementos suspeitos detectados'
        ];
        let anexosExistentes = 0;
        let idCampanha = 0;
        let estadoTitulo = { chave: '', duplicado: false, estado: 'inicial' };
        let pedidoTitulo = null;
        let pedidoTituloSeq = 0;
        let tempoTitulo = null;

        $('#campo-prazo').attr('min', A.amanha());
        $('#campo-descricao').attr('maxlength', 5000);

        function tituloActual() {
            return $.trim(String($('#campo-titulo').val() || ''));
        }

        function chaveTitulo(titulo) {
            return $.trim(String(titulo || '')).toLowerCase();
        }

        function actualizarContador() {
            const texto = String($('#campo-descricao').val() || '');
            $('#conta-descricao').text(Array.from(texto).length);
        }

        function actualizarMeta() {
            const valor = Number(String($('#campo-meta').val() || '').replace(',', '.'));
            $('#preview-meta').text(isFinite(valor) && valor > 0 ? A.mt2(valor) : '—');
        }

        function actualizarDocumentosCategoria() {
            const $select = $('#campo-categoria');
            const $alvo = $('#documentos-categoria');
            if (!$alvo.length) return;
            const id = String($select.val() || '');
            const categorias = $select.data('categorias') || [];
            let categoria = null;
            categorias.forEach(function (c) {
                if (String(c.id) === id) categoria = c;
            });
            $alvo.html(categoria ? A.documentosCategoriaHtml(categoria) : '');
        }

        function avaliarChecklist(totalNovos) {
            const titulo = tituloActual();
            const descricao = $.trim(String($('#campo-descricao').val() || ''));
            const categoria = parseInt(String($('#campo-categoria').val() || '0'), 10) || 0;
            const meta = Number(String($('#campo-meta').val() || '').replace(',', '.'));
            const prazo = String($('#campo-prazo').val() || '');
            const provincia = String($('#provincia').val() || '');
            const provinciaValida = provincia !== '' && A.provincias.indexOf(provincia) !== -1;
            const docsSeleccionados = typeof totalNovos === 'number'
                ? totalNovos
                : A.ficheirosSeleccionados('#campo-ficheiros').length;
            const totalDocs = anexosExistentes + docsSeleccionados;
            const suspeito = /<\s*script|javascript\s*:/i.test(titulo + ' ' + descricao);
            const categorias = $('#campo-categoria').data('categorias') || [];
            let categoriaAtual = null;
            categorias.forEach(function (c) {
                if (Number(c.id) === categoria) categoriaAtual = c;
            });
            const tituloValido = titulo.length >= 5 && A.textoSignificativo(titulo, 1);
            const descricaoValida = descricao.length >= 30 && A.textoSignificativo(descricao, 5);
            const conteudoCoerente = tituloValido && descricaoValida && !!categoriaAtual
                && A.categoriaCorrespondeConteudo(categoriaAtual, titulo, descricao);

            const chave = chaveTitulo(titulo);
            const estadoAtualTitulo = chave && estadoTitulo.chave === chave ? estadoTitulo.estado : 'inicial';
            const tituloDuplicado = estadoAtualTitulo === 'duplicado';
            const tituloConfirmado = estadoAtualTitulo === 'confirmado';
            const item5Ok = titulo.length > 0 && descricao.length > 0 && !suspeito
                && tituloConfirmado && !tituloDuplicado;
            let detalhe5;
            if (suspeito) {
                detalhe5 = 'Conteúdo com elementos potencialmente proibidos.';
            } else if (titulo.length === 0 || descricao.length === 0) {
                detalhe5 = 'Preencha o título e a descrição.';
            } else if (estadoAtualTitulo === 'pendente') {
                detalhe5 = 'A verificar se o título já existe…';
            } else if (estadoAtualTitulo === 'erro') {
                detalhe5 = 'Não foi possível verificar o título. Tente novamente.';
            } else if (tituloDuplicado) {
                detalhe5 = 'Existe outra campanha com o mesmo título.';
            } else if (!tituloConfirmado) {
                detalhe5 = 'Título ainda não verificado.';
            } else {
                detalhe5 = 'Sem títulos duplicados nem conteúdo suspeito detectado.';
            }

            const itens = [
                {
                    numero: 1,
                    ok: tituloValido && descricaoValida && categoria > 0 && provinciaValida && conteudoCoerente,
                    detalhe: !tituloValido
                        ? 'Título demasiado curto ou sem conteúdo válido.'
                        : (!descricaoValida
                            ? 'Descrição demasiado curta ou sem conteúdo válido.'
                            : (categoria <= 0
                                ? 'Escolha uma categoria.'
                                : (!provinciaValida
                                    ? 'Escolha a província onde o projecto será realizado.'
                                    : (!conteudoCoerente
                                        ? 'O título, a descrição e a categoria parecem não estar de acordo.'
                                        : 'Título, descrição, categoria e província coerentes.'))))
                },
                {
                    numero: 2,
                    ok: isFinite(meta) && meta > 0,
                    detalhe: isFinite(meta) && meta > 0 ? 'Meta definida: ' + A.mt2(meta) + '.' : 'Indique uma meta financeira válida.'
                },
                {
                    numero: 3,
                    ok: !!prazo && prazo > A.hoje(),
                    detalhe: prazo && prazo > A.hoje() ? 'Data limite definida para ' + A.dataCurta(prazo) + '.' : 'Escolha uma data limite futura.'
                },
                {
                    numero: 4,
                    ok: totalDocs > 0,
                    detalhe: totalDocs > 0
                        ? totalDocs + (totalDocs === 1 ? ' documento anexado.' : ' documentos anexados.')
                        : 'Sem documentos anexados.'
                },
                {
                    numero: 5,
                    ok: item5Ok,
                    detalhe: detalhe5
                }
            ];

            return {
                itens: itens,
                todosOk: itens.every(function (it) { return it.ok; })
            };
        }

        function actualizarChecklist(evento, totalNovos) {
            const avaliacao = avaliarChecklist(totalNovos);
            $('#checklist-campanha').html(avaliacao.itens.map(function (it, i) {
                return (
                    '<div class="checklist-item ' + (it.ok ? 'is-ok' : 'is-warn') + '">' +
                        '<span class="checklist-icon">' + A.icone(it.ok ? 'check' : 'alert') + '</span>' +
                        '<div><b>' + (i + 1) + '. ' + A.esc(CHECKLIST_ITENS[i]) + '</b>' +
                        '<div class="text-xs text-muted">' + A.esc(it.detalhe) + '</div></div>' +
                    '</div>'
                );
            }).join(''));
            return avaliacao;
        }

        function consultarTitulo(titulo) {
            const limpo = $.trim(String(titulo || ''));
            const chave = chaveTitulo(limpo);
            if (!chave) {
                pedidoTituloSeq++;
                estadoTitulo = { chave: '', duplicado: false, estado: 'inicial' };
                pedidoTitulo = null;
                actualizarChecklist();
                return Promise.resolve(false);
            }
            if (estadoTitulo.chave === chave && (estadoTitulo.estado === 'confirmado' || estadoTitulo.estado === 'duplicado')) {
                return Promise.resolve(estadoTitulo.duplicado);
            }
            if (estadoTitulo.chave === chave && estadoTitulo.estado === 'pendente' && pedidoTitulo) {
                return pedidoTitulo;
            }

            const seq = ++pedidoTituloSeq;
            estadoTitulo = { chave: chave, duplicado: false, estado: 'pendente' };
            actualizarChecklist();
            const params = { titulo: limpo };
            if (idCampanha > 0) params.excluir = idCampanha;
            pedidoTitulo = A.get('campanha', 'verificarTitulo', params).then(function (res) {
                const dup = !!(res && (res.duplicado === true || res.disponivel === false));
                if (seq === pedidoTituloSeq) {
                    estadoTitulo = { chave: chave, duplicado: dup, estado: dup ? 'duplicado' : 'confirmado' };
                    actualizarChecklist();
                }
                return dup;
            }).catch(function () {
                if (seq === pedidoTituloSeq) {
                    estadoTitulo = { chave: chave, duplicado: false, estado: 'erro' };
                    actualizarChecklist();
                }
                return false;
            });
            return pedidoTitulo;
        }

        function aoAlterarTitulo() {
            if (tempoTitulo) clearTimeout(tempoTitulo);
            const titulo = tituloActual();
            const chave = chaveTitulo(titulo);
            if (!chave || estadoTitulo.chave !== chave) {
                pedidoTituloSeq++;
                estadoTitulo = { chave: '', duplicado: false, estado: 'inicial' };
                pedidoTitulo = null;
            }
            actualizarChecklist();
            if (chave) {
                tempoTitulo = setTimeout(function () {
                    consultarTitulo(titulo);
                }, 400);
            }
        }

        $('#campo-descricao').on('input', actualizarContador);
        $('#campo-meta').on('input change', actualizarMeta);
        $('#campo-categoria').on('change', actualizarDocumentosCategoria);
        $('#campo-titulo').on('input', aoAlterarTitulo);
        $form.on('input change', actualizarChecklist);
        $('#campo-ficheiros').on('change ficheirosAtualizados', actualizarChecklist);
        $('#zona-ficheiros').on('drop', function () {
            setTimeout(actualizarChecklist, 0);
        });
        $form.on('reset', function () {
            if (tempoTitulo) clearTimeout(tempoTitulo);
            pedidoTituloSeq++;
            estadoTitulo = { chave: '', duplicado: false, estado: 'inicial' };
            pedidoTitulo = null;
            setTimeout(function () {
                actualizarContador();
                actualizarMeta();
                actualizarChecklist();
                actualizarDocumentosCategoria();
            }, 0);
        });

        return {
            $form: $form,
            actualizarContador: actualizarContador,
            actualizarMeta: actualizarMeta,
            actualizarChecklist: actualizarChecklist,
            actualizarDocumentosCategoria: actualizarDocumentosCategoria,
            avaliarChecklist: function () {
                return actualizarChecklist();
            },
            tituloPrecisaVerificar: function () {
                const chave = chaveTitulo(tituloActual());
                if (!chave) return false;
                return !(estadoTitulo.chave === chave
                    && (estadoTitulo.estado === 'confirmado' || estadoTitulo.estado === 'duplicado'));
            },
            verificarTitulo: function () {
                return consultarTitulo(tituloActual());
            },
            definirIdCampanha: function (id) {
                const novo = parseInt(id, 10) || 0;
                if (novo === idCampanha) return;
                if (tempoTitulo) clearTimeout(tempoTitulo);
                idCampanha = novo;
                pedidoTituloSeq++;
                estadoTitulo = { chave: '', duplicado: false, estado: 'inicial' };
                pedidoTitulo = null;
                actualizarChecklist();
            },
            definirAnexosExistentes: function (total) {
                anexosExistentes = Number(total) || 0;
                actualizarChecklist();
            }
        };
    }

    function validarCamposCampanha($form) {
        return A.validar($form, [
            {
                campo: 'titulo',
                obrigatorio: true,
                maxLen: 150,
                msgObrigatorio: 'Indique o título da campanha.',
                msg: 'O título não pode exceder 150 caracteres.',
                validar: function (v) {
                    return v.length >= 5 && A.textoSignificativo(v, 1)
                        ? ''
                        : 'Indique um título claro, com pelo menos 5 caracteres legíveis.';
                }
            },
            {
                campo: 'categoria',
                obrigatorio: true,
                msgObrigatorio: 'Escolha uma categoria para a campanha.',
                validar: function (v) {
                    const id = parseInt(v, 10) || 0;
                    if (id <= 0) return 'Escolha uma categoria para a campanha.';
                    const $select = $('#campo-categoria');
                    const lista = $select.data('categorias') || [];
                    let categoria = null;
                    lista.forEach(function (c) { if (Number(c.id) === id) categoria = c; });
                    const titulo = $.trim(String($('#campo-titulo').val() || ''));
                    const descricao = $.trim(String($('#campo-descricao').val() || ''));
                    if (categoria
                        && titulo.length >= 5 && A.textoSignificativo(titulo, 1)
                        && descricao.length >= 30 && A.textoSignificativo(descricao, 5)
                        && !A.categoriaCorrespondeConteudo(categoria, titulo, descricao)) {
                        return 'O título e a descrição não parecem corresponder à categoria escolhida.';
                    }
                    return '';
                }
            },
            {
                campo: 'meta',
                obrigatorio: true,
                msgObrigatorio: 'Indique a meta financeira.',
                validar: function (v) {
                    const n = Number(String(v).replace(',', '.'));
                    return isFinite(n) && n > 0 ? '' : 'Indique uma meta financeira válida.';
                }
            },
            {
                campo: 'provincia',
                obrigatorio: true,
                msgObrigatorio: 'Escolha a província onde o projecto será realizado.',
                validar: function (v) {
                    return A.provincias.indexOf(v) !== -1 ? '' : 'Escolha uma província válida.';
                }
            },
            {
                campo: 'prazo',
                obrigatorio: true,
                dataFutura: true,
                msgObrigatorio: 'Indique a data limite.',
                msg: 'A data limite tem de ser uma data futura.'
            },
            {
                campo: 'descricao',
                obrigatorio: true,
                maxLen: 5000,
                msgObrigatorio: 'Descreva o projecto.',
                msg: 'A descrição não pode exceder 5000 caracteres.',
                validar: function (v) {
                    return v.length >= 30 && A.textoSignificativo(v, 5)
                        ? ''
                        : 'Descreva o projecto com pelo menos 30 caracteres e frases legíveis.';
                }
            }
        ]);
    }

    function ficheirosInvalidos() {
        const problemas = [];

        const fotoInput = document.getElementById('campo-foto');
        if (fotoInput && fotoInput.files && fotoInput.files[0]) {
            const f = fotoInput.files[0];
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            const tipos = ['image/jpeg', 'image/png', 'image/webp'];
            const exts = ['jpg', 'jpeg', 'png', 'webp'];
            if ((tipos.indexOf(f.type) === -1 && exts.indexOf(ext) === -1) || f.size > 5 * 1024 * 1024) {
                problemas.push('A foto deve ser JPG, PNG ou WebP com no máximo 5 MB.');
            }
        }

        const docsFicheiros = A.ficheirosSeleccionados('#campo-ficheiros');
        if (docsFicheiros.length) {
            docsFicheiros.forEach(function (f) {
                const ext = (f.name.split('.').pop() || '').toLowerCase();
                if (['pdf', 'jpg', 'jpeg', 'png'].indexOf(ext) === -1 || f.size > 10 * 1024 * 1024) {
                    problemas.push('O ficheiro «' + f.name + '» não é permitido (PDF, JPG ou PNG até 10 MB).');
                }
            });
        }

        return problemas;
    }

    function validarAntesSubmeter($form, formCampanha) {
        const erros = validarCamposCampanha($form);
        const problemas = ficheirosInvalidos();
        if (problemas.length) erros._geral = problemas.join(' ');

        const avaliacao = formCampanha && typeof formCampanha.avaliarChecklist === 'function'
            ? formCampanha.avaliarChecklist()
            : null;
        if (avaliacao) {
            const itens = avaliacao.itens;
            if (!itens[3].ok && !erros['ficheiros[]']) {
                erros['ficheiros[]'] = 'Anexe pelo menos um documento de suporte.';
            }
            if (!itens[4].ok) {
                const detalhe = String(itens[4].detalhe || '');
                if (/mesmo título/i.test(detalhe) && !erros.titulo) {
                    erros.titulo = 'Já existe uma campanha com o mesmo título. Escolha outro.';
                } else if (/proibidos/i.test(detalhe)) {
                    erros._geral = erros._geral
                        ? erros._geral + ' Remova os elementos potencialmente proibidos do título ou da descrição.'
                        : 'Remova os elementos potencialmente proibidos do título ou da descrição.';
                }
            }
            if (!avaliacao.todosOk) {
                const pendentes = itens.filter(function (it) { return !it.ok; }).map(function (it) {
                    return it.numero + ') ' + it.detalhe;
                });
                const mensagem = 'A campanha só pode ser submetida quando os 5 itens da checklist estiverem conformes. '
                    + pendentes.join(' ');
                erros._geral = erros._geral ? erros._geral + ' ' + mensagem : mensagem;
            }
        }
        return erros;
    }

    function submeterComChecklist($form, formCampanha, $btn, textoOcupado, aoSubmeter) {
        function continuar() {
            const erros = validarAntesSubmeter($form, formCampanha);
            if (A.temErros(erros)) {
                A.mostrarErros($form, erros);
                return;
            }
            A.limparErros($form);
            A.botaoOcupado($btn, true, textoOcupado);
            aoSubmeter();
        }

        if (formCampanha.tituloPrecisaVerificar()) {
            A.botaoOcupado($btn, true, 'A verificar…');
            formCampanha.verificarTitulo().then(function () {
                A.botaoOcupado($btn, false);
                continuar();
            });
            return;
        }
        continuar();
    }

    function construirFormDataCampanha() {
        const fd = new FormData();
        fd.append('titulo', $.trim(String($('#campo-titulo').val() || '')));
        fd.append('categoria', String($('#campo-categoria').val() || ''));
        fd.append('meta', String($('#campo-meta').val() || ''));
        fd.append('prazo', String($('#campo-prazo').val() || ''));
        fd.append('provincia', String($('#provincia').val() || ''));
        fd.append('descricao', $.trim(String($('#campo-descricao').val() || '')));

        const fotoEl = document.getElementById('campo-foto');
        if (fotoEl && fotoEl.files && fotoEl.files[0]) fd.append('foto', fotoEl.files[0]);

        A.ficheirosSeleccionados('#campo-ficheiros').forEach(function (f) { fd.append('ficheiros[]', f); });
        return fd;
    }

    function iniciarNovaCampanha() {
        const form = configurarFormCampanha();
        const $form = form.$form;

        A.preencherProvincias($('#provincia'));
        A.get('categoria', 'listar').then(function (categorias) {
            A.preencherCategorias($('#campo-categoria'), categorias || []);
            form.actualizarDocumentosCategoria();
        }).catch(function () {
            A.toast('Não foi possível carregar as categorias.', 'error');
        });

        A.configurarFoto({
            zona: '#zona-foto',
            input: '#campo-foto',
            mini: '#foto-miniatura',
            nome: '#foto-nome',
            remover: '#foto-remover',
            preview: '#preview-foto',
            form: '#form-campanha'
        });
        A.configurarFicheiros({
            zona: '#zona-ficheiros',
            input: '#campo-ficheiros',
            lista: '#lista-ficheiros',
            form: '#form-campanha'
        });

        form.actualizarContador();
        form.actualizarMeta();
        form.actualizarChecklist();

        $form.on('submit', function (e) {
            e.preventDefault();
            const $btn = $('#btn-submeter');
            submeterComChecklist($form, form, $btn, 'A submeter…', function () {
                A.postForm('campanha', 'criar', construirFormDataCampanha()).then(function (res) {
                    const avisos = (res && res.avisos) || [];
                    if (avisos.length) {
                        A.irPara('painel.html', 'Campanha submetida, mas alguns ficheiros não foram guardados: ' + avisos.join(' '), 'warning');
                    } else {
                        A.irPara('painel.html', 'Campanha submetida para validação. Será notificado quando o administrador decidir.');
                    }
                }).catch(function (erro) {
                    A.botaoOcupado($btn, false);
                    A.mostrarErroApi($form, erro);
                });
            });
        });
    }

    function iniciarEditarCampanha() {
        const id = parseInt(A.parametro('id') || '0', 10) || 0;
        if (id <= 0) {
            A.irPara('painel.html', 'Campanha não encontrada ou sem permissão para a editar.', 'danger');
            return;
        }

        const form = configurarFormCampanha();
        const $form = form.$form;
        const $btn = $('#btn-guardar');
        let estadoAnterior = 'pendente';
        let carregada = false;
        form.definirIdCampanha(id);

        A.botaoOcupado($btn, true, 'A carregar…');

        Promise.all([
            A.get('categoria', 'listar'),
            A.get('campanha', 'ver', { id: id })
        ]).then(function (resultados) {
            const categorias = resultados[0] || [];
            const c = resultados[1];

            if (!c || Number(c.idCriador) !== Number(A.utilizador.idPapel)) {
                A.irPara('painel.html', 'Campanha não encontrada ou sem permissão para a editar.', 'danger');
                return;
            }
            if (['pendente', 'rejeitada'].indexOf(c.estado) === -1) {
                A.irPara('painel.html', 'Campanhas aprovadas, suspensas ou encerradas já não podem ser editadas.', 'warning');
                return;
            }

            estadoAnterior = c.estado;
            carregada = true;
            A.botaoOcupado($btn, false);

            A.preencherCategorias($('#campo-categoria'), categorias, c.categoria ? c.categoria.id : '');
            A.preencherProvincias($('#provincia'), c.provincia || '');
            form.actualizarDocumentosCategoria();
            $('#campo-titulo').val(c.titulo || '');
            $('#campo-meta').val((Number(c.metaFinanceira) || 0).toFixed(2));
            $('#campo-prazo').val(String(c.dataLimite || '').substring(0, 10));
            $('#campo-descricao').val(c.descricao || '');
            $('#badge-estado').html(A.badgeEstado(c.estado));

            const thumb = Number(c.thumb) || 1;
            const $preview = $('#preview-foto');
            for (let i = 1; i <= 8; i++) $preview.removeClass('thumb-' + i);
            $preview.addClass('thumb-' + thumb);

            A.configurarFoto({
                zona: '#zona-foto',
                input: '#campo-foto',
                mini: '#foto-miniatura',
                nome: '#foto-nome',
                remover: '#foto-remover',
                preview: '#preview-foto',
                form: '#form-campanha',
                fotoInicial: c.foto ? A.url(c.foto) : null
            });
            A.configurarFicheiros({
                zona: '#zona-ficheiros',
                input: '#campo-ficheiros',
                lista: '#lista-ficheiros',
                form: '#form-campanha'
            });

            form.actualizarContador();
            form.actualizarMeta();
            form.definirAnexosExistentes((c.anexos || []).length);
            form.verificarTitulo();

            const rejeicao = (c.historico || []).filter(function (h) { return h.decisao === 'rejeitada'; })[0];
            if (rejeicao) {
                $('#aviso-rejeicao').html(
                    '<div class="alert alert-danger">' +
                        A.icone('alert') +
                        '<div><b>Campanha rejeitada.</b> Motivo: ' + A.esc(rejeicao.motivoRejeicao || '') + '</div>' +
                    '</div>'
                );
            }

            const totalAnexos = (c.anexos || []).length;
            $('#hint-anexos').text(totalAnexos + ' documento(s) já enviados. Os novos são acrescentados aos existentes.');
        }).catch(function (erro) {
            A.botaoOcupado($btn, false);
            const mensagem = (erro && (erro.status === 404 || erro.status === 403))
                ? 'Campanha não encontrada ou sem permissão para a editar.'
                : ((erro && erro.mensagem) || 'Não foi possível carregar a campanha.');
            A.irPara('painel.html', mensagem, 'danger');
        });

        $form.on('submit', function (e) {
            e.preventDefault();
            if (!carregada) return;

            submeterComChecklist($form, form, $btn, 'A guardar…', function () {
                A.postForm('campanha', 'editar', construirFormDataCampanha(), { params: { id: id } }).then(function (res) {
                    const avisos = (res && res.avisos) || [];
                    if (avisos.length) {
                        A.irPara('painel.html', 'Campanha actualizada, mas alguns ficheiros não foram guardados: ' + avisos.join(' '), 'warning');
                    } else if (estadoAnterior === 'rejeitada') {
                        A.irPara('painel.html', 'Campanha corrigida e reenviada para validação.');
                    } else {
                        A.irPara('painel.html', 'Campanha actualizada com sucesso.');
                    }
                }).catch(function (erro) {
                    A.botaoOcupado($btn, false);
                    A.mostrarErroApi($form, erro);
                });
            });
        });
    }

    /* =========================================================
       As minhas doações
       ========================================================= */

    function iniciarMinhasDoacoes() {
        const $alvo = $('#minhas-doacoes-conteudo');
        const u = A.utilizador;
        if (!u) return;

        if (!A.temFuncionalidade('Consultar doações e recibos')) {
            $alvo.html(
                '<div class="empty mt-32">' +
                    '<b>Funcionalidade não disponível</b>' +
                    'A funcionalidade «Consultar doações e recibos» não está activa para o seu perfil.' +
                    '<div class="mt-16 flex gap-8" style="justify-content:center">' +
                        '<a class="btn btn-primary" href="explorar.html">Explorar campanhas</a>' +
                    '</div>' +
                '</div>'
            );
            return;
        }

        $alvo.html('<div class="empty mt-32"><b>A carregar doações…</b>Aguarde um momento.</div>');

        A.get('doacao', 'minhas').then(function (d) {
            const est = d.estatisticas || {};
            const doacoes = d.doacoes || [];
            const metodos = d.metodos || [];
            const campanhasApoiadas = Number(est.campanhas) || 0;

            let opcoesMetodos = '<option value="todas">Todos</option>';
            metodos.forEach(function (m) {
                opcoesMetodos += '<option value="' + A.esc(m.nome) + '">' + A.esc(m.nome) + '</option>';
            });

            const pendentes = Number(est.pendentes) || 0;
            let linhas = '';
            if (doacoes.length === 0) {
                linhas =
                    '<tr><td colspan="7">' +
                        '<div class="empty">' +
                            '<b>Ainda não fez doações</b>' +
                            'Descubra campanhas validadas e apoie a primeira causa.' +
                            '<div class="mt-16"><a class="btn btn-primary" href="explorar.html">Explorar campanhas</a></div>' +
                        '</div>' +
                    '</td></tr>';
            } else {
                linhas = doacoes.map(function (doado) {
                    const camp = doado.campanha || { id: doado.idCampanha, titulo: 'Campanha #' + doado.idCampanha };
                    const nomeMetodo = (doado.metodo && doado.metodo.nome) ? doado.metodo.nome : '—';
                    const visibilidade = doado.anonima
                        ? '<span class="badge badge-dark">Anónima</span>'
                        : '<span class="badge badge-primary">Pública</span>';
                    const estadoDoacao = String(doado.estado || 'confirmada');
                    const pagamento = doado.pagamento || {};
                    let estadoHtml = A.badgeEstado(estadoDoacao);
                    if (estadoDoacao === 'pendente') {
                        estadoHtml += '<div class="text-xs text-muted mt-8">A aguardar confirmação no telemóvel</div>';
                    } else if (estadoDoacao === 'falhada' && pagamento.mensagemFalha) {
                        estadoHtml += '<div class="text-xs text-muted mt-8">' + A.esc(pagamento.mensagemFalha) + '</div>';
                    }
                    const recibo = estadoDoacao === 'confirmada'
                        ? '<a class="btn btn-sm btn-outline" href="recibo.html?id=' + Number(doado.id) + '">' + A.icone('file') + 'Recibo</a>'
                        : '<span class="text-muted text-sm">—</span>';
                    return (
                        '<tr data-metodo="' + A.esc(nomeMetodo) + '">' +
                            '<td>' + A.dataCurta(doado.data) + '</td>' +
                            '<td><a href="campanha.html?id=' + Number(camp.id) + '">' + A.esc(camp.titulo) + '</a></td>' +
                            '<td><b>' + A.mt2(doado.valor) + '</b></td>' +
                            '<td>' + A.esc(nomeMetodo) + '</td>' +
                            '<td>' + estadoHtml + '</td>' +
                            '<td>' + visibilidade + '</td>' +
                            '<td class="text-right">' + recibo + '</td>' +
                        '</tr>'
                    );
                }).join('');
            }

            const html =
                '<div class="stat-grid">' +
                    stat('Total doado', A.mt(est.total), 'Todas as contribuições', 'heart', '') +
                    stat('Doações', A.numero(est.quantidade), pendentes > 0 ? (pendentes + (pendentes === 1 ? ' pendente' : ' pendentes')) : 'Registos confirmados', 'wallet', 'blue') +
                    stat('Doação média', A.mt(est.media), 'Por contribuição', 'chart', 'amber') +
                    stat('Campanhas apoiadas', A.numero(campanhasApoiadas), 'Projectos diferentes', 'target', 'rose') +
                '</div>' +
                '<div class="card mt-24">' +
                    '<div class="card-head">' +
                        '<h3>Histórico</h3>' +
                        '<div class="flex gap-8">' +
                            '<label class="text-sm text-muted" for="filtro-metodo">Método</label>' +
                            '<select class="select w-auto" id="filtro-metodo">' + opcoesMetodos + '</select>' +
                        '</div>' +
                    '</div>' +
                    '<div class="table-wrap table-flush">' +
                        '<table class="table">' +
                            '<thead>' +
                                '<tr>' +
                                    '<th>Data</th><th>Campanha</th><th>Valor</th><th>Método</th><th>Estado</th><th>Visibilidade</th><th class="text-right">Recibo</th>' +
                                '</tr>' +
                            '</thead>' +
                            '<tbody id="tabela-doacoes">' + linhas + '</tbody>' +
                        '</table>' +
                    '</div>' +
                '</div>' +
                '<div class="grid grid-2 mt-24">' +
                    '<div class="card card-soft card-pad">' +
                        '<div class="attention">' +
                            A.icone('shield', 'icon-lg') +
                            '<div>' +
                                '<b>Doações anónimas</b>' +
                                '<p class="text-sm mb-0">Quando escolhe doar de forma anónima, o seu nome não aparece na página da campanha, mas o valor é contabilizado normalmente.</p>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="card card-dark card-pad">' +
                        '<h4>O seu impacto</h4>' +
                        '<p class="text-sm mb-0">Já apoiou ' + campanhasApoiadas + ' ' + (campanhasApoiadas === 1 ? 'campanha' : 'campanhas') + '. Consulte a prestação de contas de cada uma na página do projecto.</p>' +
                    '</div>' +
                '</div>';

            $alvo.html(html);

            $('#filtro-metodo').on('change', function () {
                const metodo = String($(this).val() || 'todas');
                const $tbody = $('#tabela-doacoes');
                $tbody.find('tr[data-metodo]').each(function () {
                    const visivel = metodo === 'todas' || String($(this).attr('data-metodo')) === metodo;
                    $(this).toggle(visivel);
                });
                $tbody.find('tr[data-filtro-vazio]').remove();
                if (doacoes.length > 0 && $tbody.find('tr[data-metodo]:visible').length === 0) {
                    $tbody.append('<tr data-filtro-vazio="1"><td colspan="7">' + vazio('Sem doações neste método', 'Escolha outro método de pagamento.') + '</td></tr>');
                }
            });
        }).catch(function (erro) {
            $alvo.html(vazio('Não foi possível carregar as doações', (erro && erro.mensagem) || 'Tente recarregar a página.'));
            A.toast((erro && erro.mensagem) || 'Não foi possível carregar as doações.', 'error');
        });
    }

    /* =========================================================
       Perfil
       ========================================================= */

    function iniciarPerfil() {
        const dadosPerfil = { utilizador: null, estatisticas: {} };

        function renderCardPerfil(u, est) {
            const admin = u.tipo === 'administrador';
            return (
                '<span class="avatar' + (admin ? ' amber' : '') + '" style="width:84px;height:84px;font-size:1.6rem;margin:0 auto 14px" data-iniciais-utilizador>' + A.esc(u.iniciais) + '</span>' +
                '<h3 class="mb-0">' + A.esc(u.nome) + '</h3>' +
                '<p class="text-sm text-muted">' + A.esc(u.email) + '</p>' +
                '<span class="badge badge-primary">' + A.esc(perfilTexto(u.tipo)) + '</span>' +
                '<hr>' +
                '<div class="flex-between text-sm mb-8"><span class="text-muted">Membro desde</span><b>' + A.esc(A.dataLonga(u.dataRegisto)) + '</b></div>' +
                '<div class="flex-between text-sm mb-8"><span class="text-muted">Campanhas</span><b>' + A.numero(est.campanhas) + '</b></div>' +
                '<div class="flex-between text-sm"><span class="text-muted">Doações</span><b>' + A.numero(est.doacoes) + '</b></div>'
            );
        }

        function preencherFormPerfil(u) {
            $('#perfil-nome').val(u.nome || '');
            $('#perfil-email').val(u.email || '');
            $('#perfil-estado').val(capitalizar(u.estado || ''));
            $('#perfil-tipo').val(perfilTexto(u.tipo));
        }

        function renderNotificacoes(lista, naoLidas) {
            const total = Number(naoLidas) || 0;
            if (total > 0) {
                $('#notificacoes-badge').html('<span class="badge badge-warning">' + total + ' por ler</span>');
                $('#notificacoes-acao').html('<button class="btn btn-sm btn-outline" type="button" id="btn-marcar-todas">Marcar todas como lidas</button>');
            } else {
                $('#notificacoes-badge').empty();
                $('#notificacoes-acao').empty();
            }

            const $lista = $('#lista-notificacoes');
            if (!lista || lista.length === 0) {
                $lista.html('<p class="text-sm text-muted mb-0">Sem notificações por agora.</p>');
                return;
            }

            $lista.html(lista.map(function (n) {
                const lado = n.lida
                    ? '<span class="badge badge-dark">Lida</span>'
                    : '<span class="badge badge-warning">Nova</span>' +
                      '<button class="btn btn-sm btn-outline" type="button" data-lida="' + Number(n.id) + '">Marcar como lida</button>';
                return (
                    '<div class="flex-between gap-12 list-row">' +
                        '<div>' +
                            '<b class="text-sm">' + A.esc(n.mensagem) + '</b>' +
                            '<div class="text-xs text-muted">' + A.dataCurta(n.data) + ' · ' + A.esc(n.tipo) + '</div>' +
                        '</div>' +
                        '<div class="flex gap-8">' + lado + '</div>' +
                    '</div>'
                );
            }).join(''));
        }

        function recarregarNotificacoes() {
            return A.get('notificacao', 'listar', { limite: 5 }).then(function (d) {
                A.notificacoes = d.notificacoes || [];
                A.naoLidas = Number(d.naoLidas) || 0;
                $('[data-notificacoes] .ping').remove();
                if (A.naoLidas > 0) $('[data-notificacoes]').append('<span class="ping"></span>');
                renderNotificacoes(A.notificacoes, A.naoLidas);
            });
        }

        A.get('utilizador', 'perfil').then(function (d) {
            const u = d.utilizador;
            const est = d.estatisticas || {};
            dadosPerfil.utilizador = u;
            dadosPerfil.estatisticas = est;
            A.utilizador = $.extend({}, A.utilizador, u);
            A.actualizarInterfaceUtilizador();
            $('#perfil-card').html(renderCardPerfil(u, est));
            preencherFormPerfil(u);
            renderNotificacoes(d.notificacoes || [], d.naoLidas || 0);
        }).catch(function (erro) {
            $('#perfil-card').html(vazio('Não foi possível carregar o perfil', (erro && erro.mensagem) || 'Tente recarregar a página.'));
            A.toast((erro && erro.mensagem) || 'Não foi possível carregar o perfil.', 'error');
        });

        $('#form-perfil').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const erros = A.validar($form, [
                {
                    campo: 'nome',
                    obrigatorio: true,
                    maxLen: 100,
                    msgObrigatorio: 'Indique o nome completo.',
                    msg: 'O nome não pode exceder 100 caracteres.'
                },
                {
                    campo: 'email',
                    obrigatorio: true,
                    email: true,
                    msgObrigatorio: 'Indique o e-mail.',
                    msg: 'Indique um e-mail válido.'
                }
            ]);
            if (A.temErros(erros)) {
                A.mostrarErros($form, erros);
                return;
            }
            A.limparErros($form);

            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A guardar…');
            A.post('utilizador', 'actualizarPerfil', {
                nome: $.trim(String($('#perfil-nome').val() || '')),
                email: $.trim(String($('#perfil-email').val() || ''))
            }).then(function (res) {
                A.botaoOcupado($btn, false);
                const u = res && res.utilizador ? res.utilizador : null;
                if (u) {
                    A.utilizador = $.extend({}, A.utilizador, u);
                    dadosPerfil.utilizador = u;
                    A.actualizarInterfaceUtilizador();
                    $('#perfil-card').html(renderCardPerfil(u, dadosPerfil.estatisticas || {}));
                    preencherFormPerfil(u);
                }
                A.toast('Perfil actualizado com sucesso.', 'success');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });

        $('#form-password').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const erros = A.validar($form, [
                {
                    campo: 'passwordActual',
                    obrigatorio: true,
                    msgObrigatorio: 'Indique a password actual.'
                },
                {
                    campo: 'passwordNova',
                    obrigatorio: true,
                    minLen: 8,
                    msgObrigatorio: 'Defina a nova password.',
                    msg: 'A nova password deve ter pelo menos 8 caracteres.'
                },
                {
                    campo: 'passwordConfirma',
                    obrigatorio: true,
                    msgObrigatorio: 'Confirme a nova password.',
                    validar: function (v) {
                        return v === String($form.find('[name="passwordNova"]').val() || '')
                            ? ''
                            : 'A nova password e a confirmação não coincidem.';
                    }
                }
            ]);
            if (A.temErros(erros)) {
                A.mostrarErros($form, erros);
                return;
            }
            A.limparErros($form);

            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A alterar…');
            A.post('utilizador', 'alterarPassword', {
                passwordActual: String($('#pass-atual').val() || ''),
                passwordNova: String($('#pass-nova').val() || ''),
                passwordConfirma: String($('#pass-confirma').val() || '')
            }).then(function () {
                A.botaoOcupado($btn, false);
                $form[0].reset();
                A.limparErros($form);
                A.toast('Password alterada com sucesso.', 'success');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });

        $('#notificacoes').on('click', '[data-lida]', function () {
            const $btn = $(this);
            const id = parseInt($btn.attr('data-lida'), 10) || 0;
            if (id <= 0) return;
            A.botaoOcupado($btn, true, 'A marcar…');
            A.post('notificacao', 'marcarLida', { id: id }).then(function () {
                return recarregarNotificacoes();
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.toast((erro && erro.mensagem) || 'Não foi possível marcar a notificação.', 'error');
            });
        });

        $('#notificacoes').on('click', '#btn-marcar-todas', function () {
            const $btn = $(this);
            A.botaoOcupado($btn, true, 'A marcar…');
            A.post('notificacao', 'marcarTodas', {}).then(function () {
                A.toast('Todas as notificações foram marcadas como lidas.', 'success');
                return recarregarNotificacoes();
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.toast((erro && erro.mensagem) || 'Não foi possível marcar as notificações.', 'error');
            });
        });
    }

    /* =========================================================
       Prestação de contas
       ========================================================= */

    function iniciarPrestacaoContas() {
        const $acoes = $('#prestacao-acoes');
        const $conteudo = $('#prestacao-conteudo');
        const estado = {
            seleccionada: null,
            totais: { recebido: 0, gasto: 0, saldo: 0, execucao: 0 }
        };

        function carregar() {
            const param = A.parametro('campanha') || '';
            A.get('prestacao', 'listar', { campanha: param }).then(function (d) {
                const campanhas = d.campanhas || [];
                const c = d.seleccionada;

                if (campanhas.length === 0 || !c) {
                    $acoes.empty();
                    estado.seleccionada = null;
                    $conteudo.html(
                        '<div class="empty mt-32">' +
                            '<b>Sem campanhas disponíveis</b>' +
                            'A prestação de contas só está disponível para campanhas aprovadas ou encerradas.' +
                            '<div class="mt-16"><a class="btn btn-primary" href="nova-campanha.html">Criar campanha</a></div>' +
                        '</div>'
                    );
                    return;
                }

                estado.seleccionada = c;
                estado.totais = d.totais || estado.totais;
                const t = estado.totais;
                const recebido = Number(t.recebido) || 0;
                const gasto = Number(t.gasto) || 0;
                const saldo = Number(t.saldo);
                const execucao = Number(t.execucao) || 0;

                let opcoes = '';
                campanhas.forEach(function (item) {
                    opcoes += '<option value="' + Number(item.id) + '"' +
                        (Number(item.id) === Number(c.id) ? ' selected' : '') + '>' +
                        A.esc(item.titulo) + '</option>';
                });

                $acoes.html(
                    '<form method="get" action="prestacao-contas.html">' +
                        '<select class="select w-auto" name="campanha" id="select-campanha">' + opcoes + '</select>' +
                    '</form>' +
                    '<a class="btn btn-primary" href="campanha.html?id=' + Number(c.id) + '#contas">' + A.icone('eye') + ' Ver contas públicas</a>'
                );
                $('#select-campanha').on('change', function () { this.form.submit(); });

                const prestacoes = d.prestacoes || [];
                let linhas = '';
                if (prestacoes.length === 0) {
                    linhas = '<tr><td colspan="4">' + vazio('Sem despesas registadas', 'Adicione a primeira despesa da campanha.') + '</td></tr>';
                } else {
                    linhas = prestacoes.map(function (p) {
                        const anexos = p.anexos || [];
                        const comprovativos = anexos.length === 0
                            ? '<span class="text-sm text-muted">Sem ficheiro</span>'
                            : anexos.map(function (a) {
                                return '<a class="badge badge-success" href="' + A.esc(A.url(a.caminho)) + '" target="_blank" rel="noopener">' +
                                    A.icone('file') + A.esc(a.nomeFicheiro) + '</a>';
                            }).join(' ');
                        return (
                            '<tr>' +
                                '<td><b>' + A.esc(p.descricao) + '</b><div class="text-sm text-muted">' + A.dataCurta(p.data) + '</div></td>' +
                                '<td>' + A.mt2(p.valorUtilizado) + '</td>' +
                                '<td>' + comprovativos + '</td>' +
                                '<td class="text-right">' +
                                    '<button class="btn btn-icon btn-outline" type="button" data-remover-despesa="' + Number(p.id) + '" aria-label="Remover despesa">' + A.icone('trash') + '</button>' +
                                '</td>' +
                            '</tr>'
                        );
                    }).join('');
                }

                const largura = Math.min(100, Math.max(0, execucao));
                const saldoValor = isFinite(saldo) ? saldo : (recebido - gasto);

                $conteudo.html(
                    '<div class="alert alert-info">' +
                        A.icone('shield') +
                        '<div><b>Prestação de contas pública</b> Cada despesa deve ter um comprovativo. O relatório fica visível na página da campanha.</div>' +
                    '</div>' +
                    '<div class="stat-grid">' +
                        stat('Recebido', A.mt(recebido), 'Doações confirmadas', 'wallet', '') +
                        stat('Gasto', A.mt(gasto), 'Despesas registadas', 'file', 'amber') +
                        stat('Saldo', A.mt(saldoValor), 'Disponível', 'target', 'blue') +
                        stat('Execução', execucao + '%', 'Do valor recebido', 'chart', 'rose') +
                    '</div>' +
                    '<div class="card mt-24">' +
                        '<div class="card-head">' +
                            '<div>' +
                                '<h3>Despesas da campanha</h3>' +
                                '<p class="text-sm text-muted mb-0">' + A.esc(c.titulo) + '</p>' +
                            '</div>' +
                            '<button class="btn btn-primary btn-sm" type="button" data-modal-open="#modal-despesa">' +
                                A.icone('plus') + ' Adicionar despesa' +
                            '</button>' +
                        '</div>' +
                        '<div class="card-body pb-0">' +
                            '<div class="progress-row"><span class="text-sm text-muted">Execução do orçamento</span><b>' + execucao + '%</b></div>' +
                            '<div class="progress"><span style="width:' + largura + '%"></span></div>' +
                        '</div>' +
                        '<div class="table-wrap table-flush" style="margin-top:18px">' +
                            '<table class="table">' +
                                '<thead><tr><th>Descrição</th><th>Valor</th><th>Comprovativo</th><th class="text-right">Acções</th></tr></thead>' +
                                '<tbody id="tabela-despesas">' + linhas + '</tbody>' +
                            '</table>' +
                        '</div>' +
                    '</div>' +
                    '<div class="grid grid-2 mt-24">' +
                        '<div class="card card-pad">' +
                            '<h4>Actualizações para apoiadores</h4>' +
                            '<p class="text-sm text-muted">Ao registar despesas, os apoiadores podem consultar a prestação de contas na página pública da campanha.</p>' +
                            '<a class="btn btn-outline mt-8" href="campanha.html?id=' + Number(c.id) + '#contas">' + A.icone('eye') + ' Consultar página pública</a>' +
                        '</div>' +
                        '<div class="card card-soft card-pad">' +
                            '<h4>Boas práticas</h4>' +
                            '<ul class="text-sm text-muted" style="padding-left:18px;margin:0">' +
                                '<li>Registe as despesas à medida que acontecem.</li>' +
                                '<li>Anexe sempre factura ou recibo.</li>' +
                                '<li>Explique desvios ao orçamento inicial.</li>' +
                                '<li>Publique actualizações pelo menos uma vez por mês.</li>' +
                            '</ul>' +
                        '</div>' +
                    '</div>'
                );
            }).catch(function (erro) {
                $conteudo.html(vazio('Não foi possível carregar a prestação de contas', (erro && erro.mensagem) || 'Tente recarregar a página.'));
                A.toast((erro && erro.mensagem) || 'Não foi possível carregar a prestação de contas.', 'error');
            });
        }

        $conteudo.on('click', '[data-remover-despesa]', function () {
            const id = parseInt($(this).attr('data-remover-despesa'), 10) || 0;
            if (id <= 0 || !estado.seleccionada) return;
            const idCampanha = Number(estado.seleccionada.id);
            A.confirmar('Remover esta despesa da prestação de contas?', 'Remover despesa', 'Remover').then(function (sim) {
                if (!sim) return;
                A.post('prestacao', 'apagar', { id: id }).then(function () {
                    A.irPara('prestacao-contas.html?campanha=' + idCampanha, 'Despesa removida da prestação de contas.');
                }).catch(function (erro) {
                    A.toast((erro && erro.mensagem) || 'Não foi possível remover a despesa.', 'error');
                });
            });
        });

        $('#modal-despesa').on('show.bs.modal', function () {
            const t = estado.totais || {};
            const saldoDisponivel = Math.max(0, (Number(t.recebido) || 0) - (Number(t.gasto) || 0));
            $('#despesa-saldo').text(A.mt2(saldoDisponivel));
            const formEl = document.getElementById('form-despesa');
            if (formEl) formEl.reset();
            A.limparErros($('#form-despesa'));
            $('#despesa-data').attr('max', A.hoje()).val(A.hoje());
        });

        $('#form-despesa').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            if (!estado.seleccionada) return;

            const erros = A.validar($form, [
                {
                    campo: 'descricao',
                    obrigatorio: true,
                    maxLen: 5000,
                    msgObrigatorio: 'Indique a descrição da despesa.',
                    msg: 'A descrição não pode exceder 5000 caracteres.'
                },
                {
                    campo: 'valor',
                    obrigatorio: true,
                    msgObrigatorio: 'Indique o valor da despesa.',
                    validar: function (v) {
                        const n = Number(String(v).replace(',', '.'));
                        return isFinite(n) && n > 0 ? '' : 'Indique um valor válido.';
                    }
                },
                {
                    campo: 'data',
                    obrigatorio: true,
                    msgObrigatorio: 'Indique a data da despesa.',
                    validar: function (v) {
                        return v <= A.hoje() ? '' : 'A data da despesa não pode ser futura.';
                    }
                }
            ]);

            const compInput = document.getElementById('despesa-comprovativo');
            const comp = compInput && compInput.files ? compInput.files[0] : null;
            if (comp) {
                const ext = (comp.name.split('.').pop() || '').toLowerCase();
                if (['pdf', 'jpg', 'jpeg', 'png'].indexOf(ext) === -1) {
                    erros.comprovativo = 'Use um ficheiro PDF, JPG ou PNG.';
                } else if (comp.size > 10 * 1024 * 1024) {
                    erros.comprovativo = 'O comprovativo deve ter no máximo 10 MB.';
                }
            }

            if (A.temErros(erros)) {
                A.mostrarErros($form, erros);
                return;
            }
            A.limparErros($form);

            const idCampanha = Number(estado.seleccionada.id);
            const fd = new FormData();
            fd.append('idCampanha', String(idCampanha));
            fd.append('descricao', $.trim(String($('#despesa-desc').val() || '')));
            fd.append('valor', String($('#despesa-valor').val() || ''));
            fd.append('data', String($('#despesa-data').val() || ''));
            if (comp) fd.append('comprovativo', comp);

            const $btn = $('#btn-guardar-despesa');
            A.botaoOcupado($btn, true, 'A guardar…');
            A.postForm('prestacao', 'criar', fd).then(function (res) {
                const avisos = (res && res.avisos) || [];
                if (avisos.length) {
                    A.irPara('prestacao-contas.html?campanha=' + idCampanha, 'Despesa registada, mas o comprovativo não foi guardado: ' + avisos.join(' '), 'warning');
                } else {
                    A.irPara('prestacao-contas.html?campanha=' + idCampanha, 'Despesa registada na prestação de contas.');
                }
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });

        carregar();
    }

    /* =========================================================
       Recibo
       ========================================================= */

    function iniciarRecibo() {
        const id = parseInt(A.parametro('id') || '0', 10) || 0;
        const $carregando = $('#recibo-carregando');
        const $erro = $('#recibo-erro');
        const $conteudo = $('#recibo-conteudo');
        const $formEmail = $('#form-email-recibo');
        const $emailDestino = $('#email-recibo-destino');
        const $btnEmail = $('#btn-email-recibo');

        $btnEmail.prop('disabled', true);
        $('#btn-imprimir').on('click', function () {
            window.print();
        });

        $('#modal-email-recibo').on('show.bs.modal', function () {
            const emailConta = (A.utilizador && A.utilizador.email) ? String(A.utilizador.email) : '';
            if (!$.trim(String($emailDestino.val() || '')) && emailConta) {
                $emailDestino.val(emailConta);
            }
            A.limparErros($formEmail);
        });

        $formEmail.on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const erros = A.validar($form, [
                {
                    campo: 'email',
                    obrigatorio: true,
                    email: true,
                    maxLen: 255,
                    msgObrigatorio: 'Indique o e-mail de destino.',
                    msg: 'Indique um e-mail válido.'
                }
            ]);
            if (A.temErros(erros)) {
                A.mostrarErros($form, erros);
                return;
            }
            A.limparErros($form);

            const email = $.trim(String($emailDestino.val() || ''));
            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A enviar…');
            A.post('doacao', 'emailRecibo', { id: id, email: email }).then(function (res) {
                A.botaoOcupado($btn, false);
                A.fecharModal('#modal-email-recibo');
                A.toast((res && res.mensagem) || 'Recibo enviado por e-mail.', 'success');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });

        function mostrarErro(mensagem) {
            $carregando.addClass('oculto');
            $conteudo.addClass('oculto');
            $('#recibo-erro-texto').text(mensagem || 'Recibo não encontrado.');
            $erro.removeClass('oculto');
        }

        if (id <= 0) {
            mostrarErro('Recibo não encontrado.');
            return;
        }

        A.get('doacao', 'recibo', { id: id }).then(function (d) {
            document.title = 'Recibo #' + Number(d.id) + ' — Apoia';

            const numero = Number(d.id) || 0;
            const ano = String(d.data || '').substring(0, 4) || String(new Date().getFullYear());
            const codigo = 'REC-' + ano + '-' + String(numero).padStart(6, '0');
            const estadoDoacao = String(d.estado || 'confirmada');
            const pagamento = d.pagamento || {};
            const anonima = !!d.anonima;
            const camp = d.campanha;

            const item = function (rotulo, valorHtml, extra) {
                return '<div class="recibo-item">' +
                    '<div class="recibo-rotulo">' + A.esc(rotulo) + '</div>' +
                    '<div class="recibo-valor">' + valorHtml + (extra ? '<small>' + A.esc(extra) + '</small>' : '') + '</div>' +
                    '</div>';
            };

            const itens = [];
            itens.push(item(
                'Doador',
                A.esc(d.doadorNome || 'Apoiador'),
                anonima ? 'Contribuição exibida como anónima na página pública' : ''
            ));
            itens.push(item(
                'Método de pagamento',
                A.esc(d.metodoNome || (d.metodo && d.metodo.nome) || '—')
            ));
            itens.push(
                '<div class="recibo-item recibo-item-largo">' +
                    '<div class="recibo-rotulo">Campanha</div>' +
                    '<div class="recibo-valor">' +
                        (camp
                            ? '<b>' + A.esc(camp.titulo) + '</b><br>' +
                              '<a class="recibo-link-campanha" href="campanha.html?id=' + Number(camp.id) + '">Ver página da campanha</a>'
                            : '<b>Campanha #' + Number(d.idCampanha) + '</b>') +
                    '</div>' +
                '</div>'
            );
            itens.push(item('Data da doação', A.esc(dataHoraTexto(d.data))));
            if (pagamento.telefoneFormatado) {
                itens.push(item('Telefone', A.esc(pagamento.telefoneFormatado)));
            }
            if (pagamento.pagoEm) {
                itens.push(item('Pagamento confirmado em', A.esc(dataHoraTexto(pagamento.pagoEm))));
            }

            let aviso = '';
            if (estadoDoacao === 'falhada') {
                aviso = '<div class="recibo-aviso falha">' + A.icone('alert') +
                    '<div><b>Pagamento não concluído</b>' +
                    A.esc(pagamento.mensagemFalha || 'O pagamento não foi confirmado e o valor não foi contabilizado.') +
                    '</div></div>';
            } else if (estadoDoacao === 'pendente') {
                aviso = '<div class="recibo-aviso pendente">' + A.icone('clock') +
                    '<div><b>Pagamento em confirmação</b>' +
                    'O pagamento ainda está a ser confirmado no telemóvel. Este recibo será actualizado quando o pagamento for concluído.' +
                    '</div></div>';
            }

            const estadoBadge = A.badgeEstado(estadoDoacao);
            const anonimaBadge = anonima ? '<span class="badge badge-dark">Doação anónima</span>' : '';

            $conteudo.html(
                '<div class="recibo-topo">' +
                    '<div class="recibo-marca">' +
                        '<span class="brand-mark">A</span>' +
                        '<div><b>Apoia</b><span>Plataforma de Financiamento Colectivo</span></div>' +
                    '</div>' +
                    '<div class="recibo-identidade">' +
                        '<div class="recibo-tipo">Recibo de doação</div>' +
                        '<h2>#' + A.esc(String(numero).padStart(6, '0')) + '</h2>' +
                        '<div class="recibo-codigo">' + A.esc(codigo) + ' · ' + A.esc(dataHoraTexto(d.data)) + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="recibo-corpo">' +
                    '<div class="recibo-dados">' + itens.join('') + '</div>' +
                    '<div class="recibo-valor-box">' +
                        '<div>' +
                            '<div class="recibo-rotulo">Valor da contribuição</div>' +
                            '<div class="recibo-estado-linha">' + estadoBadge + anonimaBadge + '</div>' +
                        '</div>' +
                        '<div class="recibo-montante">' + A.mt2(d.valor) + '</div>' +
                    '</div>' +
                    aviso +
                    '<div class="recibo-rodape">' +
                        '<div><b>Comprovativo interno</b><br>Documento gerado electronicamente pela plataforma Apoia para fins de comprovativo interno. Não constitui comprovativo fiscal de pagamento.</div>' +
                        '<div class="recibo-rodape-direita"><b>' + A.esc(codigo) + '</b><br>Emitido electronicamente</div>' +
                    '</div>' +
                '</div>'
            );

            $carregando.addClass('oculto');
            $erro.addClass('oculto');
            $conteudo.removeClass('oculto');
            $btnEmail.prop('disabled', false);
        }).catch(function (erro) {
            const mensagem = (erro && erro.status === 404)
                ? 'Recibo não encontrado.'
                : ((erro && erro.status === 403)
                    ? 'Sem permissão para consultar este recibo.'
                    : ((erro && erro.mensagem) || 'Não foi possível carregar o recibo.'));
            mostrarErro(mensagem);
        });
    }

    /* ---------- Arranque ---------- */

    $(function () {
        const pagina = $('body').data('page');
        A.iniciarLayout().then(function (sessao) {
            if (!sessao) return;

            if (pagina === 'painel') iniciarPainel();
            else if (pagina === 'nova-campanha') iniciarNovaCampanha();
            else if (pagina === 'editar-campanha') iniciarEditarCampanha();
            else if (pagina === 'minhas-doacoes') iniciarMinhasDoacoes();
            else if (pagina === 'perfil') iniciarPerfil();
            else if (pagina === 'prestacao-contas') iniciarPrestacaoContas();
            else if (pagina === 'recibo') iniciarRecibo();
        });
    });
})(jQuery);
