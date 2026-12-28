/* =========================================================
   Apoia — Autenticação (HTML + Bootstrap 5 + jQuery)
   entrar.html, registo.html, recuperar-password.html,
   redefinir-password.html
   ========================================================= */
(function ($) {
    'use strict';

    const A = window.Apoia;

    /* Páginas (relativas a frontend/) para onde é permitido voltar depois de iniciar sessão. */
    const PAGINAS_PERMITIDAS = [
        'index.html', 'explorar.html', 'campanha.html',
        'painel.html', 'nova-campanha.html', 'editar-campanha.html',
        'minhas-doacoes.html', 'perfil.html', 'prestacao-contas.html', 'recibo.html',
        'admin/pendentes.html', 'admin/publicadas.html', 'admin/validar.html', 'admin/utilizadores.html', 'admin/relatorios.html'
    ];

    function nextSeguro() {
        const bruto = A.parametro('next');
        if (!bruto) return null;
        const texto = String(bruto).trim();
        if (texto === '') return null;
        if (texto.indexOf('\\') !== -1) return null;
        if (texto.charAt(0) === '/') return null;
        if (texto.indexOf('..') !== -1) return null;
        if (/^[a-z][a-z0-9+.-]*:/i.test(texto)) return null;
        const pagina = texto.split(/[?#]/)[0].toLowerCase();
        if (PAGINAS_PERMITIDAS.indexOf(pagina) === -1) return null;
        return texto;
    }

    function actualizarSessao(dados) {
        if (!dados) return;
        if (dados.csrf) A.csrf = dados.csrf;
        A.utilizador = dados.utilizador || null;
        $.ajaxSetup({ headers: { 'X-CSRF-Token': A.csrf } });
    }

    function manterNextNoLink(seletor, pagina) {
        const bruto = A.parametro('next');
        const href = A.appUrl(pagina) + (bruto ? '?next=' + encodeURIComponent(bruto) : '');
        $(seletor).attr('href', href);
    }

    /* ---------- Entrar ---------- */

    function iniciarEntrar() {
        const $form = $('#form-entrar');
        if (!$form.length) return;

        manterNextNoLink('#link-registo', 'registo.html');

        $form.on('submit', function (e) {
            e.preventDefault();

            const erros = A.validar($form, [
                {
                    campo: 'email',
                    obrigatorio: true,
                    email: true,
                    msgObrigatorio: 'Indique o seu e-mail.',
                    msg: 'Indique um e-mail válido.'
                },
                {
                    campo: 'password',
                    obrigatorio: true,
                    minLen: 6,
                    msgObrigatorio: 'Indique a sua password.',
                    msg: 'A password deve ter pelo menos 6 caracteres.'
                }
            ]);

            if (A.temErros(erros)) {
                A.mostrarErros($form, erros, 'Verifique os dados de acesso.');
                return;
            }

            A.limparErros($form);
            const dados = {
                email: $.trim($form.find('[name="email"]').val()),
                password: String($form.find('[name="password"]').val() || '')
            };
            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A entrar…');

            A.post('auth', 'entrar', dados).then(function (res) {
                actualizarSessao(res);
                const destino = nextSeguro() || A.homePerfil(res.utilizador.tipo);
                A.irPara(destino, 'Sessão iniciada. Bem-vindo de volta, ' + res.utilizador.nome + '.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });
    }

    /* ---------- Criar conta ---------- */

    function iniciarRegisto() {
        const $form = $('#form-registo');
        if (!$form.length) return;

        manterNextNoLink('#link-entrar', 'entrar.html');

        $form.on('submit', function (e) {
            e.preventDefault();

            const erros = A.validar($form, [
                {
                    campo: 'nome',
                    obrigatorio: true,
                    maxLen: 100,
                    msgObrigatorio: 'Indique o nome completo ou da organização.',
                    msg: 'O nome não pode exceder 100 caracteres.'
                },
                {
                    campo: 'email',
                    obrigatorio: true,
                    email: true,
                    msgObrigatorio: 'Indique o seu e-mail.',
                    msg: 'Indique um e-mail válido.'
                },
                {
                    campo: 'tipo',
                    obrigatorio: true,
                    msgObrigatorio: 'Escolha o tipo de conta.',
                    validar: function (valor) {
                        return valor === 'criador' || valor === 'apoiador' ? '' : 'Escolha o tipo de conta.';
                    }
                },
                {
                    campo: 'password',
                    obrigatorio: true,
                    minLen: 6,
                    msgObrigatorio: 'Defina uma password.',
                    msg: 'A password deve ter pelo menos 6 caracteres.'
                },
                {
                    campo: 'termos',
                    checkbox: true,
                    obrigatorio: true,
                    msgObrigatorio: 'Tem de aceitar os termos de utilização para criar a conta.'
                }
            ]);

            if (A.temErros(erros)) {
                A.mostrarErros($form, erros, 'Verifique os dados da conta.');
                return;
            }

            A.limparErros($form);
            const dados = {
                nome: $.trim($form.find('[name="nome"]').val()),
                email: $.trim($form.find('[name="email"]').val()),
                tipo: $form.find('[name="tipo"]').val(),
                password: String($form.find('[name="password"]').val() || ''),
                termos: $form.find('[name="termos"]').is(':checked')
            };
            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A criar conta…');

            A.post('auth', 'registo', dados).then(function (res) {
                actualizarSessao(res);
                const destino = nextSeguro() || A.homePerfil(res.utilizador.tipo);
                A.irPara(destino, 'Conta criada com sucesso. Bem-vindo à Apoia, ' + res.utilizador.nome + '.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });
    }

    /* ---------- Recuperar password ---------- */

    function iniciarRecuperar() {
        const $form = $('#form-recuperar');
        if (!$form.length) return;
        const $resultado = $('#resultado-recuperacao');

        $form.on('submit', function (e) {
            e.preventDefault();

            const erros = A.validar($form, [
                {
                    campo: 'email',
                    obrigatorio: true,
                    email: true,
                    msgObrigatorio: 'Indique o seu e-mail.',
                    msg: 'Indique um e-mail válido.'
                }
            ]);

            if (A.temErros(erros)) {
                A.mostrarErros($form, erros, 'Verifique o e-mail indicado.');
                return;
            }

            A.limparErros($form);
            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A preparar o link…');

            A.post('auth', 'recuperarPassword', {
                email: $.trim($form.find('[name="email"]').val())
            }).then(function (res) {
                A.botaoOcupado($btn, false);
                const mensagem = (res && res.mensagem) || 'Se existir uma conta activa com este e-mail, foi gerado um link para redefinir a password.';

                let html =
                    '<div class="alert alert-info">' + A.icone('send') +
                        '<div><b>Pedido recebido</b>' + A.esc(mensagem) + '</div>' +
                    '</div>';

                if (res && res.linkRecuperacao) {
                    const minutos = Number(res.expiraEmMinutos) || 30;
                    html +=
                        '<div class="alert alert-warning">' + A.icone('alert') +
                            '<div><b>Link de recuperação (ambiente local)</b>' +
                                'O envio de e-mail não está configurado neste servidor. ' +
                                'Use o botão abaixo para definir uma nova password. ' +
                                'O link é válido por ' + minutos + ' minutos e só pode ser usado uma vez.' +
                            '</div>' +
                        '</div>' +
                        '<a class="btn btn-primary btn-block" id="btn-abrir-recuperacao" href="' + A.esc(res.linkRecuperacao) + '">Definir nova password</a>';
                }

                html += '<button class="btn btn-outline btn-block mt-8" type="button" id="btn-outro-email">Usar outro e-mail</button>';

                $form.addClass('oculto');
                $resultado.html(html).removeClass('oculto');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                A.mostrarErroApi($form, erro);
            });
        });

        $resultado.on('click', '#btn-outro-email', function () {
            $resultado.addClass('oculto').empty();
            $form.removeClass('oculto');
            A.limparErros($form);
            $form.find('[name="email"]').trigger('focus');
        });
    }

    /* ---------- Definir nova password ---------- */

    function iniciarRedefinir() {
        const $form = $('#form-redefinir');
        if (!$form.length) return;
        const $carregando = $('#redefinir-carregando');
        const $invalido = $('#redefinir-invalido');
        const $textoInvalido = $('#redefinir-invalido-texto');
        const token = String(A.parametro('token') || '').trim();

        function mostrarInvalido(mensagem) {
            $carregando.addClass('oculto');
            $form.addClass('oculto');
            if (mensagem) $textoInvalido.text(mensagem);
            $invalido.removeClass('oculto');
        }

        function mostrarFormulario() {
            $carregando.addClass('oculto');
            $invalido.addClass('oculto');
            $form.removeClass('oculto');
        }

        if (!token) {
            mostrarInvalido('O link de recuperação está incompleto. Peça um novo link.');
            return;
        }

        A.get('auth', 'validarToken', { token: token }).then(function (res) {
            if (res && res.valido) mostrarFormulario();
            else mostrarInvalido();
        }).catch(function () {
            mostrarInvalido('Não foi possível validar o link. Tente novamente.');
        });

        $form.on('submit', function (e) {
            e.preventDefault();

            const erros = A.validar($form, [
                {
                    campo: 'passwordNova',
                    obrigatorio: true,
                    minLen: 6,
                    msgObrigatorio: 'Defina uma nova password.',
                    msg: 'A password deve ter pelo menos 6 caracteres.'
                },
                {
                    campo: 'passwordConfirma',
                    obrigatorio: true,
                    msgObrigatorio: 'Confirme a nova password.',
                    validar: function (valor) {
                        return valor === String($form.find('[name="passwordNova"]').val() || '')
                            ? ''
                            : 'As passwords não coincidem.';
                    }
                }
            ]);

            if (A.temErros(erros)) {
                A.mostrarErros($form, erros, 'Verifique a nova password.');
                return;
            }

            A.limparErros($form);
            const $btn = $form.find('button[type="submit"]');
            A.botaoOcupado($btn, true, 'A guardar…');

            A.post('auth', 'redefinirPassword', {
                token: token,
                passwordNova: String($form.find('[name="passwordNova"]').val() || ''),
                passwordConfirma: String($form.find('[name="passwordConfirma"]').val() || '')
            }).then(function () {
                A.irPara('entrar.html', 'Password redefinida com sucesso. Inicie sessão com a nova password.');
            }).catch(function (erro) {
                A.botaoOcupado($btn, false);
                if (erro && /inválido|expir/i.test(erro.mensagem || '')) {
                    mostrarInvalido(erro.mensagem);
                    return;
                }
                A.mostrarErroApi($form, erro);
            });
        });
    }

    /* ---------- Arranque ---------- */

    $(function () {
        const pagina = $('body').data('page');
        A.iniciarLayout().then(function (sessao) {
            if (!sessao) return;

            /* A página de redefinição aceita sempre o token, mesmo com sessão aberta. */
            if (pagina === 'redefinir-password') {
                iniciarRedefinir();
                return;
            }

            /* Já autenticado: segue para o destino ou para a área do perfil. */
            if (sessao.utilizador) {
                A.irPara(nextSeguro() || A.homePerfil(sessao.utilizador.tipo));
                return;
            }

            if (pagina === 'recuperar-password') iniciarRecuperar();
            else if (pagina === 'registo') iniciarRegisto();
            else iniciarEntrar();
        });
    });
})(jQuery);
