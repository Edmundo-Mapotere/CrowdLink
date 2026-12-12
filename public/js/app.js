/* =========================================================
   Apoia — Comportamento do protótipo (jQuery)
   ========================================================= */
(function ($) {
  "use strict";

  var Apoia = window.Apoia = {};
  var D = window.DADOS;

  /* ---------------- Ícones (sprite SVG injetado) ---------------- */
  var SPRITE = ''
    + '<svg xmlns="http://www.w3.org/2000/svg" style="display:none">'
    + '<symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v9a2 2 0 0 1-2 2h-4v-6H9v6H5a2 2 0 0 1-2-2z"/></symbol>'
    + '<symbol id="i-compass" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/></symbol>'
    + '<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>'
    + '<symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 19V10M10 19V5M16 19v-6M2 19h20"/></symbol>'
    + '<symbol id="i-wallet" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M16 14h2"/></symbol>'
    + '<symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.2a3.5 3.5 0 0 1 0 6.6M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></symbol>'
    + '<symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4-3 7.5-7 9-4-1.5-7-5-7-9V6z"/><path d="M9 12l2 2 4-4"/></symbol>'
    + '<symbol id="i-file" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/></symbol>'
    + '<symbol id="i-logout" viewBox="0 0 24 24"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 8l-4 4 4 4M6 12h9"/></symbol>'
    + '<symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6z"/><path d="M10 19a2 2 0 0 0 4 0"/></symbol>'
    + '<symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>'
    + '<symbol id="i-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>'
    + '<symbol id="i-check" viewBox="0 0 24 24"><path d="M4 12.5l5 5L20 6.5"/></symbol>'
    + '<symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>'
    + '<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>'
    + '<symbol id="i-download" viewBox="0 0 24 24"><path d="M12 4v10M8 10l4 4 4-4M4 19h16"/></symbol>'
    + '<symbol id="i-edit" viewBox="0 0 24 24"><path d="M4 20h4L20 8a2.5 2.5 0 0 0-3.5-3.5L4 16z"/></symbol>'
    + '<symbol id="i-trash" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></symbol>'
    + '<symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.6"/></symbol>'
    + '<symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 4.6-7 9-7 9z"/></symbol>'
    + '<symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></symbol>'
    + '<symbol id="i-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></symbol>'
    + '<symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3l9 16H3z"/><path d="M12 9v5M12 17v.5"/></symbol>'
    + '<symbol id="i-book" viewBox="0 0 24 24"><path d="M4 5a2 2 0 0 1 2-2h6v17H6a2 2 0 0 0-2 2z"/><path d="M20 5a2 2 0 0 0-2-2h-6v17h6a2 2 0 0 1 2 2z"/></symbol>'
    + '<symbol id="i-drop" viewBox="0 0 24 24"><path d="M12 3s6 6.5 6 10a6 6 0 0 1-12 0c0-3.5 6-10 6-10z"/></symbol>'
    + '<symbol id="i-leaf" viewBox="0 0 24 24"><path d="M4 20c0-9 6-15 16-16 0 10-6 16-16 16z"/><path d="M9 15c2-4 5-6 8-7"/></symbol>'
    + '<symbol id="i-music" viewBox="0 0 24 24"><path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/></symbol>'
    + '<symbol id="i-briefcase" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 12h18"/></symbol>'
    + '<symbol id="i-cpu" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2"/><rect x="9.5" y="9.5" width="5" height="5"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/></symbol>'
    + '<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.6-3.6"/></symbol>'
    + '<symbol id="i-filter" viewBox="0 0 24 24"><path d="M3 5h18l-7 8v6l-4 2v-8z"/></symbol>'
    + '<symbol id="i-upload" viewBox="0 0 24 24"><path d="M12 16V4M8 8l4-4 4 4M4 20h16"/></symbol>'
    + '<symbol id="i-send" viewBox="0 0 24 24"><path d="M21 3L10 14M21 3l-7 18-4-7-7-4z"/></symbol>'
    + '<symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></symbol>'
    + '<symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></symbol>'
    + '<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>'
    + '<symbol id="i-card" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h3"/></symbol>'
    + '</svg>';

  Apoia.icone = function (nome, classe) {
    return '<svg class="icon ' + (classe || '') + '" aria-hidden="true"><use href="#i-' + nome + '"></use></svg>';
  };

  /* ---------------- Formatadores ---------------- */
  var nf0 = new Intl.NumberFormat("pt-PT", { maximumFractionDigits: 0 });
  var nf2 = new Intl.NumberFormat("pt-PT", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  Apoia.mt = function (v) { return nf0.format(v) + " MT"; };
  Apoia.mt2 = function (v) { return nf2.format(v) + " MT"; };
  Apoia.num = function (v) { return nf0.format(v); };
  Apoia.pct = function (a, m) { return m > 0 ? Math.min(100, Math.round((a / m) * 100)) : 0; };
  Apoia.data = function (iso) {
    if (!iso) return "—";
    var p = String(iso).slice(0, 10).split("-");
    return p.length === 3 ? p[2] + "/" + p[1] + "/" + p[0] : iso;
  };
  Apoia.dataLonga = function (iso) {
    var meses = ["Jan", "Fev", "Mar", "Abr", "Mai", "Jun", "Jul", "Ago", "Set", "Out", "Nov", "Dez"];
    var d = new Date(iso + "T00:00:00");
    if (isNaN(d)) return Apoia.data(iso);
    return d.getDate() + " " + meses[d.getMonth()] + " " + d.getFullYear();
  };
  Apoia.diasRestantes = function (prazo) {
    var fim = new Date(prazo + "T23:59:59");
    var dias = Math.ceil((fim - new Date()) / 86400000);
    return dias;
  };
  Apoia.prazoTexto = function (prazo, estado) {
    if (estado === "encerrada") return "Campanha encerrada";
    var d = Apoia.diasRestantes(prazo);
    if (d < 0) return "Prazo terminado em " + Apoia.data(prazo);
    if (d === 0) return "Último dia";
    if (d === 1) return "Termina amanhã";
    return "Termina em " + d + " dias";
  };
  Apoia.categoria = function (id) {
    var c = D.categorias.filter(function (x) { return x.id === id; })[0];
    return c ? c.nome : id;
  };
  Apoia.categoriaIcone = function (id) {
    var c = D.categorias.filter(function (x) { return x.id === id; })[0];
    return c ? c.icone : "target";
  };
  Apoia.campanha = function (id) {
    return D.campanhas.filter(function (c) { return c.id === id; })[0] || null;
  };

  /* ---------------- Etiquetas de estado ---------------- */
  var ESTADOS = {
    aprovada:  { texto: "Aprovada",   classe: "badge-success" },
    pendente:  { texto: "Pendente",   classe: "badge-warning" },
    rejeitada: { texto: "Rejeitada",  classe: "badge-danger"  },
    encerrada: { texto: "Encerrada",  classe: "badge-dark"    }
  };
  Apoia.badgeEstado = function (estado) {
    var e = ESTADOS[estado] || { texto: estado, classe: "badge-dark" };
    return '<span class="badge ' + e.classe + '"><span class="dot"></span>' + e.texto + "</span>";
  };

  /* ---------------- Notificações (toast) ---------------- */
  Apoia.toast = function (mensagem, tipo, titulo) {
    var $wrap = $(".toast-wrap");
    if (!$wrap.length) $wrap = $('<div class="toast-wrap"></div>').appendTo("body");
    var icone = tipo === "success" ? "check" : (tipo === "error" ? "alert" : "bell");
    var $t = $(
      '<div class="toast ' + (tipo || "") + '">' +
        Apoia.icone(icone) +
        '<div><b>' + (titulo || (tipo === "success" ? "Sucesso" : tipo === "error" ? "Erro" : "Aviso")) + "</b>" + mensagem + "</div>" +
        '<button class="close" type="button" aria-label="Fechar">&times;</button>' +
      "</div>"
    ).appendTo($wrap);
    $t.find(".close").on("click", function () { $t.fadeOut(150, function () { $t.remove(); }); });
    setTimeout(function () { $t.fadeOut(300, function () { $t.remove(); }); }, 5200);
  };

  /* ---------------- Validação de campos ---------------- */
  Apoia.marcar = function ($campo, ok, mensagem) {
    var $f = $campo.closest(".field");
    $f.removeClass("is-invalid is-valid");
    if (ok) { $f.addClass("is-valid"); return true; }
    $f.addClass("is-invalid");
    if (mensagem) $f.find(".field-error").text(mensagem);
    return false;
  };

  /* ---------------- Cartão de campanha ---------------- */
  Apoia.cartao = function (c, opcoes) {
    var o = $.extend({ mostrarEstado: false, compacto: false }, opcoes);
    var p = Apoia.pct(c.arrecadado, c.meta);
    var cheia = c.arrecadado >= c.meta;
    var fechada = c.estado === "encerrada";
    var cls = cheia ? "full" : (p < 35 ? "warn" : "");
    return '' +
      '<article class="campaign-card">' +
        '<div class="campaign-thumb thumb-' + c.thumb + '">' +
          '<div class="cover-tags">' +
            '<span class="badge badge-glass">' + Apoia.icone(Apoia.categoriaIcone(c.categoria)) + Apoia.categoria(c.categoria) + "</span>" +
            (c.destaque ? '<span class="badge badge-glass">' + Apoia.icone("heart") + "Destaque</span>" : "") +
            (o.mostrarEstado ? '<span class="badge badge-glass">' + ESTADOS[c.estado].texto + "</span>" : "") +
          "</div>" +
        "</div>" +
        '<div class="campaign-body">' +
          '<h3><a href="campanha.html?id=' + c.id + '">' + c.titulo + "</a></h3>" +
          '<p class="desc">' + c.resumo + "</p>" +
          '<div class="campaign-meta">' +
            '<span class="flex gap-4">' + Apoia.icone("user") + c.criador.nome + (c.criador.verificado ? ' <span class="badge badge-primary" style="padding:1px 7px;font-size:.62rem">Verificado</span>' : "") + "</span>" +
          "</div>" +
          '<div class="campaign-footer">' +
            '<div class="progress-row"><span><b>' + Apoia.mt(c.arrecadado) + "</b> de " + Apoia.mt(c.meta) + "</span><b>" + p + "%</b></div>" +
            '<div class="progress thin ' + cls + '"><span style="width:' + p + '%"></span></div>' +
            '<div class="campaign-meta mt-8">' +
              '<span>' + Apoia.icone("users") + " " + Apoia.num(c.apoiadores) + " apoiadores</span>" +
              '<span class="text-muted">•</span>' +
              '<span>' + Apoia.icone("clock") + " " + Apoia.prazoTexto(c.prazo, c.estado) + "</span>" +
            "</div>" +
          "</div>" +
        "</div>" +
      "</article>";
  };

  Apoia.renderizar = function ($alvo, lista, opcoes) {
    if (!lista.length) {
      $alvo.html('<div class="empty" style="grid-column:1/-1"><b>Nenhuma campanha encontrada</b>Tente outra pesquisa ou remova os filtros aplicados.</div>');
      return;
    }
    $alvo.html(lista.map(function (c) { return Apoia.cartao(c, opcoes); }).join(""));
  };

  /* ---------------- Modais ---------------- */
  function abrirModal(sel) { $(sel).addClass("is-open"); $("body").css("overflow", "hidden"); }
  function fecharModal($m) { $m.removeClass("is-open"); $("body").css("overflow", ""); }

  $(document).on("click", "[data-modal-open]", function (e) {
    e.preventDefault();
    abrirModal($(this).data("modal-open"));
  });
  $(document).on("click", "[data-modal-close]", function (e) {
    e.preventDefault();
    fecharModal($(this).closest(".modal-backdrop"));
  });
  $(document).on("click", ".modal-backdrop", function (e) {
    if (e.target === this) fecharModal($(this));
  });
  $(document).on("keydown", function (e) {
    if (e.key === "Escape") fecharModal($(".modal-backdrop.is-open"));
  });

  /* ---------------- Abas genéricas ---------------- */
  $(document).on("click", ".tab[data-tab]", function () {
    var alvo = $(this).data("tab");
    $(this).closest(".tabs").find(".tab").removeClass("is-active");
    $(this).addClass("is-active");
    $(".tab-panel[data-panel]").removeClass("is-active").filter('[data-panel="' + alvo + '"]').addClass("is-active");
  });

  /* ---------------- Navegação móvel ---------------- */
  $(document).on("click", ".nav-toggle", function () { $(".site-nav").toggleClass("is-open"); });
  $(document).on("click", "[data-sidebar-toggle]", function () {
    $(".sidebar").toggleClass("is-open");
    $(".sidebar-backdrop").toggleClass("is-open");
  });
  $(document).on("click", ".sidebar-backdrop", function () {
    $(".sidebar").removeClass("is-open");
    $(this).removeClass("is-open");
  });

  /* ---------------- Âncoras internas ---------------- */
  $(document).on("click", 'a[href*="#"]', function (e) {
    var destino = new URL(this.href, location.href);
    if (destino.pathname !== location.pathname || !destino.hash) return;
    var alvo = document.querySelector(destino.hash);
    if (!alvo) return;
    e.preventDefault();
    $(".site-nav").removeClass("is-open");
    history.replaceState(null, "", destino.hash);
    alvo.scrollIntoView();
  });

  /* ---------------- Arranque ---------------- */
  $(function () {
    $("body").prepend(SPRITE);

    // Sessão
    $("[data-sessao-nome]").text(D.sessao.nome);
    $("[data-sessao-email]").text(D.sessao.email);
    $("[data-sessao-perfil]").text(D.sessao.perfil);
    $("[data-sessao-iniciais]").text(D.sessao.iniciais);

    // Contadores gerais do hero
    var totalArrecadado = D.campanhas.reduce(function (s, c) { return s + c.arrecadado; }, 0);
    $("[data-total-arrecadado]").text(Apoia.mt(totalArrecadado));
    $("[data-total-campanhas]").text(D.campanhas.filter(function (c) { return c.estado === "aprovada"; }).length);
    $("[data-total-apoiadores]").text(Apoia.num(D.campanhas.reduce(function (s, c) { return s + c.apoiadores; }, 0)));

    var pagina = $("body").data("page");
    if (Apoia.paginas && Apoia.paginas[pagina]) Apoia.paginas[pagina]();

    // Reajusta o salto para âncoras depois de o conteúdo ser renderizado
    function irParaAncora() {
      if (!location.hash) return;
      var alvo = document.querySelector(location.hash);
      if (alvo) alvo.scrollIntoView();
    }
    irParaAncora();
    $(window).on("load", irParaAncora);
  });

  /* =========================================================
     Páginas
     ========================================================= */
  Apoia.paginas = {};

  /* ---------- Início ---------- */
  Apoia.paginas.inicio = function () {
    var destaques = D.campanhas.filter(function (c) { return c.estado === "aprovada" && c.destaque; });
    Apoia.renderizar($("#grelha-destaques"), destaques);

    var recentes = D.campanhas.filter(function (c) { return c.estado === "aprovada" && !c.destaque; }).slice(0, 3);
    Apoia.renderizar($("#grelha-recentes"), recentes);

    var c = destaques[0];
    if (c) {
      $("#hero-campanha").html(
        '<a href="campanha.html?id=' + c.id + '" class="campaign-thumb thumb-' + c.thumb + '" style="display:block;border-radius:14px;text-decoration:none">' +
          '<span class="badge badge-glass">' + Apoia.icone("heart") + "Em destaque</span>" +
        "</a>" +
        '<div class="mt-16 flex-between gap-12"><div><small class="text-muted">' + Apoia.categoria(c.categoria) + "</small>" +
        '<h3 style="margin:2px 0 0;font-size:1.05rem"><a href="campanha.html?id=' + c.id + '">' + c.titulo + "</a></h3></div></div>" +
        '<div class="mini-progress">' +
          '<div class="progress-row mt-8"><span><b>' + Apoia.mt(c.arrecadado) + "</b> de " + Apoia.mt(c.meta) + "</span><b>" + Apoia.pct(c.arrecadado, c.meta) + "%</b></div>" +
          '<div class="progress"><span style="width:' + Apoia.pct(c.arrecadado, c.meta) + '%"></span></div>' +
          '<div class="campaign-meta mt-8"><span>' + Apoia.icone("users") + " " + Apoia.num(c.apoiadores) + " apoiadores</span><span>•</span><span>" + Apoia.prazoTexto(c.prazo, c.estado) + "</span></div>" +
        "</div>"
      );
    }

    // Filtros rápidos do hero → explorar
    $(".hero-busca").on("submit", function (e) {
      e.preventDefault();
      var q = $(this).find("input").val().trim();
      window.location.href = "explorar.html" + (q ? "?q=" + encodeURIComponent(q) : "");
    });
  };

  /* ---------- Explorar ---------- */
  Apoia.paginas.explorar = function () {
    var params = new URLSearchParams(window.location.search);
    var estado = { q: params.get("q") || "", cat: params.get("cat") || "todas", ordem: "recentes" };

    function aplicar() {
      var lista = D.campanhas.filter(function (c) { return c.estado === "aprovada"; });
      if (estado.cat !== "todas") lista = lista.filter(function (c) { return c.categoria === estado.cat; });
      if (estado.q) {
        var q = estado.q.toLowerCase();
        lista = lista.filter(function (c) {
          return (c.titulo + " " + c.resumo + " " + c.criador.nome).toLowerCase().indexOf(q) > -1;
        });
      }
      if (estado.ordem === "financiadas") lista.sort(function (a, b) { return Apoia.pct(b.arrecadado, b.meta) - Apoia.pct(a.arrecadado, a.meta); });
      if (estado.ordem === "prazo") lista.sort(function (a, b) { return new Date(a.prazo) - new Date(b.prazo); });
      if (estado.ordem === "meta") lista.sort(function (a, b) { return b.meta - a.meta; });

      $("#resultado-total").text(lista.length + (lista.length === 1 ? " campanha" : " campanhas"));
      $("#resultado-termo").text(estado.q ? 'para “' + estado.q + '”' : "");
      Apoia.renderizar($("#grelha-explorar"), lista);
    }

    $("#filtro-pesquisa").val(estado.q);
    $(".chip[data-cat]").removeClass("is-active").filter('[data-cat="' + estado.cat + '"]').addClass("is-active");

    $(".chip[data-cat]").on("click", function () {
      $(".chip[data-cat]").removeClass("is-active");
      $(this).addClass("is-active");
      estado.cat = $(this).data("cat");
      aplicar();
    });
    $("#filtro-ordem").on("change", function () { estado.ordem = $(this).val(); aplicar(); });
    $("#filtro-pesquisa").on("input", function () { estado.q = $(this).val().trim(); aplicar(); });
    $("#form-pesquisa").on("submit", function (e) { e.preventDefault(); estado.q = $("#filtro-pesquisa").val().trim(); aplicar(); });

    aplicar();
  };

  /* ---------- Detalhe da campanha ---------- */
  Apoia.paginas.campanha = function () {
    var id = new URLSearchParams(window.location.search).get("id") || "clinica-marracuene";
    var c = Apoia.campanha(id) || D.campanhas[0];
    var p = Apoia.pct(c.arrecadado, c.meta);

    document.title = c.titulo + " — Apoia";

    $("#c-titulo").text(c.titulo);
    $("#c-resumo").text(c.resumo);
    $("#c-categoria").text(Apoia.categoria(c.categoria));
    $("#c-badge-categoria").html(Apoia.icone(Apoia.categoriaIcone(c.categoria)) + Apoia.categoria(c.categoria));
    $("#c-capa").addClass("thumb-" + c.thumb);

    var outras = D.campanhas.filter(function (x) { return x.estado === "aprovada" && x.id !== c.id; }).slice(0, 3);
    Apoia.renderizar($("#grelha-relacionadas"), outras);
    $("#c-criador").text(c.criador.nome);
    $("#c-criador-iniciais").text(c.criador.iniciais);
    $("#c-criador-meta").text(c.criador.tipo + " · " + c.criador.provincia);
    $("#c-prazo").text(Apoia.prazoTexto(c.prazo, c.estado));
    $("#c-prazo-data").text(Apoia.dataLonga(c.prazo));
    $("#c-apoiadores").text(Apoia.num(c.apoiadores));
    $("#c-arrecadado").text(Apoia.mt(c.arrecadado));
    $("#c-meta").text(Apoia.mt(c.meta));
    $("#c-falta").text(Apoia.mt(Math.max(0, c.meta - c.arrecadado)));
    $("#c-percent").text(p + "%");
    $("#c-barra").css("width", p + "%");
    $("#c-descricao").html(
      "<p>" + c.resumo + " Este protótipo apresenta o texto completo da campanha, com o contexto do problema, o plano de execução e a forma como cada contribuição será utilizada.</p>" +
      "<p>Os fundos recolhidos serão aplicados exclusivamente nas actividades descritas no orçamento anexo. A equipa publica actualizações regulares e a prestação de contas fica disponível a todos os apoiadores.</p>"
    );

    $("#c-documentos").html(c.documentos.length
      ? c.documentos.map(function (d) {
          return '<div class="flex-between gap-12" style="padding:10px 0;border-bottom:1px solid var(--line)">' +
            '<span class="flex gap-8">' + Apoia.icone("file") + "<span>" + d + "</span></span>" +
            '<button class="btn btn-sm btn-outline" type="button">' + Apoia.icone("download") + "Abrir</button></div>";
        }).join("")
      : '<p class="text-muted text-sm mb-0">Esta campanha ainda não tem documentos anexados.</p>');

    $("#c-atualizacoes").html(c.atualizacoes.length
      ? '<div class="timeline">' + c.atualizacoes.map(function (a) {
          return '<div class="timeline-item"><time>' + Apoia.dataLonga(a.data) + "</time><b>" + a.titulo + "</b><p>" + a.texto + "</p></div>";
        }).join("") + "</div>"
      : '<p class="text-muted text-sm mb-0">Ainda não existem actualizações publicadas.</p>');

    $("#c-contribuicoes").html(D.contribuicoes.map(function (d) {
      return '<div class="donor">' +
        '<span class="avatar ' + (d.anonima ? "amber" : "") + '">' + (d.anonima ? "?" : d.nome.substr(0, 2).toUpperCase()) + "</span>" +
        '<div class="donor-info"><b>' + d.nome + "</b><span>" + d.data + "</span></div>" +
        '<span class="amount">' + Apoia.mt(d.valor) + "</span>" +
      "</div>";
    }).join(""));

    // Formulário de doação
    var montantes = [200, 500, 1000, 2500, 5000, 10000];
    $("#doar-montantes").html(montantes.map(function (v) {
      return '<button type="button" data-valor="' + v + '">' + Apoia.num(v) + "</button>";
    }).join(""));
    $("#doar-montantes").on("click", "button", function () {
      $("#doar-montantes button").removeClass("is-active");
      $(this).addClass("is-active");
      $("#doar-valor").val($(this).data("valor"));
      $("#doar-erro").hide();
    });

    $("#form-doar").on("submit", function (e) {
      e.preventDefault();
      var valor = parseFloat($("#doar-valor").val());
      if (!valor || valor < 50) {
        $("#doar-erro").show();
        return;
      }
      $("#doar-erro").hide();
      fecharModal($("#modal-doar"));
      c.arrecadado += valor;
      c.apoiadores += 1;
      var novo = Apoia.pct(c.arrecadado, c.meta);
      $("#c-arrecadado").text(Apoia.mt(c.arrecadado));
      $("#c-apoiadores").text(Apoia.num(c.apoiadores));
      $("#c-percent").text(novo + "%");
      $("#c-barra").css("width", novo + "%");
      $("#c-falta").text(Apoia.mt(Math.max(0, c.meta - c.arrecadado)));
      Apoia.toast("Doação registada com sucesso. Obrigado pelo seu apoio.", "success");
      this.reset();
      $("#doar-montantes button").removeClass("is-active");
    });
  };

  /* ---------- Autenticação ---------- */
  Apoia.paginas.entrar = function () {
    $("#form-entrar").on("submit", function (e) {
      e.preventDefault();
      var email = $("#login-email").val().trim();
      var pass = $("#login-pass").val();
      var ok = true;
      ok = Apoia.marcar($("#login-email"), /^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(email), "Indique um e-mail válido.") && ok;
      ok = Apoia.marcar($("#login-pass"), pass.length >= 6, "A password deve ter pelo menos 6 caracteres.") && ok;
      if (!ok) return;
      $("#btn-entrar").prop("disabled", true).text("A entrar…");
      setTimeout(function () { window.location.href = "painel.html"; }, 700);
    });
  };

  Apoia.paginas.registo = function () {
    $("#form-registo").on("submit", function (e) {
      e.preventDefault();
      var nome = $("#reg-nome").val().trim();
      var email = $("#reg-email").val().trim();
      var pass = $("#reg-pass").val();
      var tipo = $("#reg-tipo").val();
      var termos = $("#reg-termos").is(":checked");
      var ok = true;
      ok = Apoia.marcar($("#reg-nome"), nome.length >= 3, "Indique o nome completo.") && ok;
      ok = Apoia.marcar($("#reg-email"), /^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(email), "Indique um e-mail válido.") && ok;
      ok = Apoia.marcar($("#reg-pass"), pass.length >= 6, "Use pelo menos 6 caracteres.") && ok;
      ok = Apoia.marcar($("#reg-tipo"), !!tipo, "Escolha o tipo de conta.") && ok;
      if (!termos) {
        Apoia.toast("É necessário aceitar os termos de utilização.", "error");
        ok = false;
      }
      if (!ok) return;
      Apoia.toast("Conta criada com sucesso. Verifique o seu e-mail para activar.", "success");
      setTimeout(function () { window.location.href = "entrar.html"; }, 1200);
    });
  };

  /* ---------- Painel do criador ---------- */
  Apoia.paginas.painel = function () {
    var minhas = D.campanhas.filter(function (c) { return ["clinica-marracuene", "bolsas-matola", "curso-programacao"].indexOf(c.id) > -1; });
    var total = minhas.reduce(function (s, c) { return s + c.arrecadado; }, 0);
    var ativas = minhas.filter(function (c) { return c.estado === "aprovada"; }).length;

    $("#stat-arrecadado").text(Apoia.mt(total));
    $("#stat-campanhas").text(minhas.length);
    $("#stat-ativas").text(ativas);
    $("#stat-apoiadores").text(Apoia.num(minhas.reduce(function (s, c) { return s + c.apoiadores; }, 0)));

    function linhas(filtro) {
      var lista = filtro === "todas" ? minhas : minhas.filter(function (c) { return c.estado === filtro; });
      if (!lista.length) {
        $("#tabela-minhas").html('<tr><td colspan="5"><div class="empty"><b>Sem campanhas neste estado</b>Escolha outro filtro ou crie uma nova campanha.</div></td></tr>');
        return;
      }
      $("#tabela-minhas").html(lista.map(function (c) {
        var p = Apoia.pct(c.arrecadado, c.meta);
        return "<tr>" +
          '<td><div class="cell-main"><span class="avatar sm thumb-' + c.thumb + '" style="color:#fff;background:none">' + c.titulo.substr(0, 1) + "</span><div><b>" + c.titulo + "</b><span>" + Apoia.categoria(c.categoria) + "</span></div></div></td>" +
          "<td>" + Apoia.badgeEstado(c.estado) + "</td>" +
          '<td><div class="progress-row" style="margin:0"><span>' + Apoia.mt(c.arrecadado) + "</span><b>" + p + "%</b></div><div class=\"progress thin\"><span style=\"width:" + p + '%"></span></div></td>' +
          "<td>" + Apoia.num(c.apoiadores) + "</td>" +
          '<td class="text-right"><div class="table-actions">' +
            '<a class="btn btn-sm btn-outline" href="campanha.html?id=' + c.id + '">' + Apoia.icone("eye") + "Ver</a>" +
            '<a class="btn btn-sm btn-outline" href="prestacao-contas.html?id=' + c.id + '">' + Apoia.icone("chart") + "Contas</a>" +
          "</div></td>" +
        "</tr>";
      }).join(""));
    }

    $(".tab[data-filtro]").on("click", function () {
      $(".tab[data-filtro]").removeClass("is-active");
      $(this).addClass("is-active");
      linhas($(this).data("filtro"));
    });
    linhas("todas");

    if (new URLSearchParams(window.location.search).get("novo") === "1") {
      Apoia.toast("Campanha submetida com sucesso. Aguarda validação do administrador.", "success");
    }
  };

  /* ---------- Nova campanha ---------- */
  Apoia.paginas["nova-campanha"] = function () {
    $("#campo-descricao").on("input", function () {
      $("#conta-descricao").text($(this).val().length);
    });
    $("#campo-meta").on("input", function () {
      var v = parseFloat($(this).val());
      $("#preview-meta").text(v > 0 ? Apoia.mt(v) : "—");
    });

    // Simulação do carregamento de ficheiros
    $("#zona-ficheiros").on("click", function () { $("#campo-ficheiros").trigger("click"); });
    $("#campo-ficheiros").on("change", function () {
      var nomes = [];
      for (var i = 0; i < this.files.length; i++) nomes.push(this.files[i].name);
      $("#lista-ficheiros").html(nomes.length
        ? nomes.map(function (n) { return '<span class="badge badge-primary">' + Apoia.icone("file") + n + "</span>"; }).join(" ")
        : "");
      Apoia.marcar($("#zona-ficheiros"), true);
    }).on("dragover", function (e) { e.preventDefault(); $("#zona-ficheiros").addClass("is-over"); })
      .on("dragleave drop", function () { $("#zona-ficheiros").removeClass("is-over"); });

    $("#form-nova").on("submit", function (e) {
      e.preventDefault();
      var titulo = $("#campo-titulo").val().trim();
      var cat = $("#campo-categoria").val();
      var meta = parseFloat($("#campo-meta").val());
      var prazo = $("#campo-prazo").val();
      var desc = $("#campo-descricao").val().trim();
      var ok = true;

      ok = Apoia.marcar($("#campo-titulo"), titulo.length >= 10, "O título deve ter pelo menos 10 caracteres.") && ok;
      ok = Apoia.marcar($("#campo-categoria"), !!cat, "Escolha uma categoria.") && ok;
      ok = Apoia.marcar($("#campo-meta"), meta >= 50000, "A meta mínima é de 50.000 MT.") && ok;
      var dataValida = !!prazo && new Date(prazo + "T23:59:59") > new Date();
      ok = Apoia.marcar($("#campo-prazo"), dataValida, "Escolha uma data futura.") && ok;
      ok = Apoia.marcar($("#campo-descricao"), desc.length >= 120, "Descreva o projecto com pelo menos 120 caracteres.") && ok;
      ok = Apoia.marcar($("#zona-ficheiros"), $("#campo-ficheiros")[0].files.length > 0, "Carregue pelo menos um documento de suporte.") && ok;

      if (!ok) {
        Apoia.toast("Existem campos obrigatórios vazios ou valores inválidos. Corrija os campos assinalados.", "error");
        return;
      }
      $("#btn-submeter").prop("disabled", true).text("A submeter…");
      setTimeout(function () { window.location.href = "painel.html?novo=1"; }, 900);
    });
  };

  /* ---------- Prestação de contas ---------- */
  Apoia.paginas["prestacao-contas"] = function () {
    var id = new URLSearchParams(window.location.search).get("id") || "clinica-marracuene";
    var c = Apoia.campanha(id) || D.campanhas[0];
    $("#pc-campanha").val(c.id);
    $("#pc-titulo").text(c.titulo);
    $("#pc-recebido").text(Apoia.mt(c.arrecadado));

    var despesas = [
      { desc: "Compra de medicamentos essenciais", valor: 180000, comprovativo: "Factura-0142.pdf" },
      { desc: "Combustível e manutenção da carrinha", valor: 64000, comprovativo: "Recibo-0087.pdf" },
      { desc: "Honorários de enfermeiros (2 meses)", valor: 120000, comprovativo: "Folha-pagamento.pdf" }
    ];

    function render() {
      var gasto = despesas.reduce(function (s, d) { return s + d.valor; }, 0);
      $("#pc-gasto").text(Apoia.mt(gasto));
      $("#pc-saldo").text(Apoia.mt(c.arrecadado - gasto));
      $("#pc-barra").css("width", Math.min(100, Math.round((gasto / c.arrecadado) * 100)) + "%");
      $("#pc-execucao").text((c.arrecadado ? Math.round((gasto / c.arrecadado) * 100) : 0) + "%");
      $("#tabela-despesas").html(despesas.length
        ? despesas.map(function (d, i) {
            return "<tr>" +
              "<td>" + d.desc + "</td>" +
              "<td>" + Apoia.mt2(d.valor) + "</td>" +
              '<td><span class="badge badge-success">' + Apoia.icone("file") + d.comprovativo + "</span></td>" +
              '<td class="text-right"><button class="btn btn-icon btn-outline" data-remover="' + i + '" type="button" title="Remover">' + Apoia.icone("trash") + "</button></td>" +
            "</tr>";
          }).join("")
        : '<tr><td colspan="4"><div class="empty"><b>Sem despesas registadas</b>Adicione a primeira despesa desta campanha.</div></td></tr>');
    }

    render();

    $("#form-despesa").on("submit", function (e) {
      e.preventDefault();
      var desc = $("#despesa-desc").val().trim();
      var valor = parseFloat($("#despesa-valor").val());
      var ok = true;
      ok = Apoia.marcar($("#despesa-desc"), desc.length >= 5, "Descreva a despesa.") && ok;
      ok = Apoia.marcar($("#despesa-valor"), valor > 0, "Indique um valor válido.") && ok;
      if (!ok) return;
      despesas.push({ desc: desc, valor: valor, comprovativo: "Comprovativo.pdf" });
      render();
      this.reset();
      $("#modal-despesa").removeClass("is-open");
      $("body").css("overflow", "");
      Apoia.toast("Despesa adicionada à prestação de contas.", "success");
    });

    $("#tabela-despesas").on("click", "[data-remover]", function () {
      despesas.splice(parseInt($(this).data("remover"), 10), 1);
      render();
      Apoia.toast("Despesa removida.", "warning");
    });

    $("#btn-publicar").on("click", function () {
      Apoia.toast("Prestação de contas publicada. Os apoiadores foram notificados.", "success");
    });
  };

  /* ---------- Histórico de doações ---------- */
  Apoia.paginas["minhas-doacoes"] = function () {
    function render(filtro) {
      var lista = D.doacoes.filter(function (d) { return filtro === "todas" || d.metodo === filtro; });
      var total = lista.reduce(function (s, d) { return s + d.valor; }, 0);
      $("#doacoes-total").text(Apoia.mt(total));
      $("#doacoes-count").text(lista.length);
      $("#doacoes-media").text(Apoia.mt(lista.length ? Math.round(total / lista.length) : 0));
      $("#tabela-doacoes").html(lista.map(function (d) {
        var c = Apoia.campanha(d.campanha);
        return "<tr>" +
          "<td>" + d.data + "</td>" +
          '<td><a href="campanha.html?id=' + c.id + '">' + c.titulo + "</a></td>" +
          "<td>" + Apoia.mt2(d.valor) + "</td>" +
          "<td>" + d.metodo + "</td>" +
          "<td>" + (d.anonima ? '<span class="badge badge-warning">Anónima</span>' : '<span class="badge badge-success">Pública</span>') + "</td>" +
          '<td class="text-right"><button class="btn btn-sm btn-outline" type="button">' + Apoia.icone("file") + "Recibo</button></td>" +
        "</tr>";
      }).join(""));
    }
    $("#filtro-metodo").on("change", function () { render($(this).val()); });
    render("todas");
  };

  /* ---------- Administração: pendentes ---------- */
  Apoia.paginas["admin-pendentes"] = function () {
    var pendentes = D.campanhas.filter(function (c) { return c.estado === "pendente"; });
    $("#pendentes-total").text(pendentes.length);

    $("#lista-pendentes").html(pendentes.map(function (c) {
      return '<div class="card card-pad">' +
        '<div class="flex-between gap-16 flex-wrap">' +
          '<div class="flex gap-12" style="min-width:0">' +
            '<span class="avatar ' + (c.thumb % 2 ? "" : "blue") + '">' + c.criador.iniciais + "</span>" +
            '<div style="min-width:0"><b style="display:block">' + c.titulo + "</b>" +
            '<span class="text-muted text-sm">' + c.criador.nome + " · " + Apoia.categoria(c.categoria) + " · submetida em " + c.submetida + "</span></div>" +
          "</div>" +
          '<div class="flex gap-8">' +
            '<a class="btn btn-sm btn-outline" href="admin-validar.html?id=' + c.id + '">' + Apoia.icone("eye") + "Analisar</a>" +
            '<a class="btn btn-sm btn-primary" href="admin-validar.html?id=' + c.id + '">' + Apoia.icone("shield") + "Validar</a>" +
          "</div>" +
        "</div>" +
        '<div class="flex gap-24 flex-wrap mt-16 text-sm text-muted">' +
          "<span>" + Apoia.icone("target") + " Meta: <b>" + Apoia.mt(c.meta) + "</b></span>" +
          "<span>" + Apoia.icone("calendar") + " Prazo: " + Apoia.data(c.prazo) + "</span>" +
          "<span>" + Apoia.icone("file") + " " + c.documentos.length + " documentos</span>" +
        "</div>" +
      "</div>";
    }).join(""));
  };

  /* ---------- Administração: validar campanha ---------- */
  Apoia.paginas["admin-validar"] = function () {
    var id = new URLSearchParams(window.location.search).get("id") || "radio-comunitaria";
    var c = Apoia.campanha(id) || D.campanhas[0];

    $("#v-titulo").text(c.titulo);
    $("#v-resumo").text(c.resumo);
    $("#v-criador").text(c.criador.nome);
    $("#v-iniciais").text(c.criador.iniciais);
    $("#v-email").text(c.criador.nome.toLowerCase().replace(/[^a-z]+/g, ".") + "@mail.mz");
    $("#v-provincia").text(c.criador.provincia);
    $("#v-categoria").text(Apoia.categoria(c.categoria));
    $("#v-meta").text(Apoia.mt(c.meta));
    $("#v-prazo").text(Apoia.dataLonga(c.prazo));
    $("#v-submetida").text(c.submetida || "—");
    $("#v-estado").html(Apoia.badgeEstado(c.estado));
    $("#v-documentos").html(c.documentos.map(function (d) {
      return '<div class="flex-between gap-12" style="padding:10px 0;border-bottom:1px solid var(--line)">' +
        '<span class="flex gap-8">' + Apoia.icone("file") + d + "</span>" +
        '<button class="btn btn-sm btn-outline" type="button">' + Apoia.icone("eye") + "Pré-visualizar</button></div>";
    }).join("") || '<p class="text-muted text-sm mb-0">Sem documentos.</p>');

    $("#btn-aprovar").on("click", function () {
      Apoia.toast("Campanha aprovada e publicada com sucesso. O criador foi notificado.", "success");
      $("#v-estado").html(Apoia.badgeEstado("aprovada"));
      $("#acoes-validacao").addClass("hide");
      $("#resultado-validacao").removeClass("hide");
    });

    $("#form-rejeitar").on("submit", function (e) {
      e.preventDefault();
      var motivo = $("#motivo-rejeicao").val().trim();
      if (!Apoia.marcar($("#motivo-rejeicao"), motivo.length >= 15, "Indique o motivo da rejeição da campanha (mínimo 15 caracteres).")) {
        Apoia.toast("Indique o motivo da rejeição da campanha.", "error");
        return;
      }
      $("#modal-rejeitar").removeClass("is-open");
      $("body").css("overflow", "");
      Apoia.toast("Campanha rejeitada. O criador foi notificado.", "success");
      $("#v-estado").html(Apoia.badgeEstado("rejeitada"));
      $("#acoes-validacao").addClass("hide");
      $("#resultado-validacao").removeClass("hide");
    });
  };

  /* ---------- Administração: utilizadores ---------- */
  Apoia.paginas["admin-utilizadores"] = function () {
    var utilizadores = D.utilizadores.slice();

    function render(filtro, q) {
      var lista = utilizadores;
      if (filtro !== "todos") lista = lista.filter(function (u) { return u.perfil.toLowerCase() === filtro; });
      if (q) {
        var t = q.toLowerCase();
        lista = lista.filter(function (u) { return (u.nome + " " + u.email).toLowerCase().indexOf(t) > -1; });
      }
      $("#utilizadores-total").text(lista.length);
      $("#tabela-utilizadores").html(lista.length ? lista.map(function (u) {
        var etiqueta = u.estado === "activo" ? "badge-success" : (u.estado === "bloqueado" ? "badge-danger" : "badge-warning");
        return '<tr data-id="' + u.id + '">' +
          '<td><div class="cell-main"><span class="avatar sm">' + u.nome.substr(0, 2).toUpperCase() + '</span><div><b>' + u.nome + '</b><span>' + u.email + "</span></div></div></td>" +
          "<td>" + u.perfil + "</td>" +
          "<td>" + u.provincia + "</td>" +
          '<td><span class="badge ' + etiqueta + '">' + u.estado + "</span></td>" +
          "<td>" + Apoia.data(u.registo) + "</td>" +
          '<td class="text-right"><div class="table-actions">' +
            '<button class="btn btn-sm btn-outline" data-acao="bloquear" type="button">' + (u.estado === "bloqueado" ? "Activar" : "Bloquear") + "</button>" +
            '<button class="btn btn-icon btn-outline" data-acao="remover" type="button" title="Remover">' + Apoia.icone("trash") + "</button>" +
          "</div></td>" +
        "</tr>";
      }).join("") : '<tr><td colspan="6"><div class="empty"><b>Nenhum utilizador encontrado</b>Ajuste a pesquisa ou o filtro.</div></td></tr>');
    }

    $("#filtro-perfil").on("change", function () { render($(this).val(), $("#pesquisa-utilizador").val()); });
    $("#pesquisa-utilizador").on("input", function () { render($("#filtro-perfil").val(), $(this).val()); });

    $("#tabela-utilizadores").on("click", "[data-acao]", function () {
      var $tr = $(this).closest("tr");
      var id = $tr.data("id");
      var u = utilizadores.filter(function (x) { return x.id === id; })[0];
      if ($(this).data("acao") === "bloquear") {
        u.estado = u.estado === "bloqueado" ? "activo" : "bloqueado";
        Apoia.toast(u.estado === "bloqueado" ? "Conta bloqueada." : "Conta activada.", "success");
      } else {
        utilizadores = utilizadores.filter(function (x) { return x.id !== id; });
        Apoia.toast("Conta removida da plataforma.", "warning");
      }
      render($("#filtro-perfil").val(), $("#pesquisa-utilizador").val());
    });

    render("todos", "");
  };

  /* ---------- Administração: relatórios ---------- */
  Apoia.paginas["admin-relatorios"] = function () {
    var max = Math.max.apply(null, D.arrecadacaoMensal.map(function (m) { return m.valor; }));
    $("#grafico-mensal").html(D.arrecadacaoMensal.map(function (m, i) {
      var h = Math.round((m.valor / max) * 100);
      return '<div class="chart-bar"><div class="bar ' + (i === D.arrecadacaoMensal.length - 1 ? "amber" : "") + '" style="height:' + h + '%" title="' + Apoia.mt(m.valor * 1000) + '"></div><span>' + m.mes + "</span></div>";
    }).join(""));

    var top = D.campanhas.filter(function (c) { return c.arrecadado > 0; })
      .sort(function (a, b) { return b.arrecadado - a.arrecadado; }).slice(0, 5);

    $("#tabela-top").html(top.map(function (c) {
      return "<tr>" +
        "<td>" + c.titulo + "</td>" +
        "<td>" + Apoia.categoria(c.categoria) + "</td>" +
        "<td>" + Apoia.mt(c.arrecadado) + "</td>" +
        "<td>" + Apoia.num(c.apoiadores) + "</td>" +
        '<td><div class="progress thin"><span style="width:' + Apoia.pct(c.arrecadado, c.meta) + '%"></span></div></td>' +
      "</tr>";
    }).join(""));

    $("#btn-exportar").on("click", function () {
      Apoia.toast("Relatório de arrecadação gerado (CSV). O descarregamento começaria agora.", "success");
    });
  };

})(jQuery);
