/* =========================================================
   Apoia — Comportamento do interface (jQuery)
   Apenas interacções de UI; os dados vêm do PHP/MySQL.
   ========================================================= */
(function ($) {
  "use strict";

  const Apoia = window.Apoia = {};

  const SPRITE = ''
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

  const nf0 = new Intl.NumberFormat("pt-PT", { maximumFractionDigits: 0 });
  Apoia.mt = function (v) { return nf0.format(v) + " MT"; };

  Apoia.toast = function (mensagem, tipo, titulo) {
    let $wrap = $(".toast-wrap");
    if (!$wrap.length) $wrap = $('<div class="toast-wrap"></div>').appendTo("body");
    const icone = tipo === "success" ? "check" : (tipo === "error" ? "alert" : "bell");
    const $t = $(
      '<div class="toast ' + (tipo || "") + '">' +
        Apoia.icone(icone) +
        '<div><b>' + (titulo || (tipo === "success" ? "Sucesso" : tipo === "error" ? "Erro" : "Aviso")) + "</b>" + mensagem + "</div>" +
        '<button class="close" type="button" aria-label="Fechar">&times;</button>' +
      "</div>"
    ).appendTo($wrap);
    $t.find(".close").on("click", function () { $t.fadeOut(150, function () { $t.remove(); }); });
    setTimeout(function () { $t.fadeOut(300, function () { $t.remove(); }); }, 5200);
  };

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

  $(document).on("click", ".tab[data-tab]", function () {
    const alvo = $(this).data("tab");
    $(this).closest(".tabs").find(".tab").removeClass("is-active");
    $(this).addClass("is-active");
    $(".tab-panel[data-panel]").removeClass("is-active").filter('[data-panel="' + alvo + '"]').addClass("is-active");
  });

  $(document).on("click", ".nav-toggle", function () { $(".site-nav").toggleClass("is-open"); });
  $(document).on("click", "[data-sidebar-toggle]", function () {
    $(".sidebar").toggleClass("is-open");
    $(".sidebar-backdrop").toggleClass("is-open");
  });
  $(document).on("click", ".sidebar-backdrop", function () {
    $(".sidebar").removeClass("is-open");
    $(this).removeClass("is-open");
  });

  $(document).on("click", 'a[href*="#"]', function (e) {
    const destino = new URL(this.href, location.href);
    if (destino.pathname !== location.pathname || !destino.hash) return;
    const alvo = document.querySelector(destino.hash);
    if (!alvo) return;
    e.preventDefault();
    $(".site-nav").removeClass("is-open");
    history.replaceState(null, "", destino.hash);
    alvo.scrollIntoView();
  });

  $(document).on("submit", "form[data-confirmar]", function (e) {
    if (!window.confirm($(this).data("confirmar"))) {
      e.preventDefault();
    }
  });

  $(function () {
    $("body").prepend(SPRITE);

    // Fecha automaticamente as mensagens do servidor.
    setTimeout(function () {
      $(".alert[data-auto]").fadeOut(400);
    }, 6000);

    // Uploads: mostra os nomes dos ficheiros escolhidos.
    $("#zona-ficheiros").on("click", function () { $("#campo-ficheiros").trigger("click"); });
    $("#campo-ficheiros").on("change", function () {
      const nomes = [];
      for (let i = 0; i < this.files.length; i++) nomes.push(this.files[i].name);
      $("#lista-ficheiros").html(nomes.length
        ? nomes.map(function (n) {
            return '<span class="badge badge-primary">' + Apoia.icone("file") + n + "</span>";
          }).join(" ")
        : "");
    }).on("dragover", function (e) { e.preventDefault(); $("#zona-ficheiros").addClass("is-over"); })
      .on("dragleave drop", function () { $("#zona-ficheiros").removeClass("is-over"); });

    // Nova campanha: contador e pré-visualização da meta.
    $("#campo-descricao").on("input", function () {
      $("#conta-descricao").text($(this).val().length);
    });
    $("#campo-meta").on("input", function () {
      const v = parseFloat($(this).val());
      $("#preview-meta").text(v > 0 ? Apoia.mt(v) : "—");
    });

    // Doação: botões de montante.
    $("#doar-montantes").on("click", "button", function () {
      $("#doar-montantes button").removeClass("is-active");
      $(this).addClass("is-active");
      $("#doar-valor").val($(this).data("valor"));
    });

    // Painel: filtro das campanhas por estado.
    $(".tab[data-filtro]").on("click", function () {
      const filtro = $(this).data("filtro");
      $(".tab[data-filtro]").removeClass("is-active");
      $(this).addClass("is-active");
      $("#tabela-minhas tr[data-estado]").each(function () {
        $(this).toggle(filtro === "todas" || $(this).data("estado") === filtro);
      });
    });

    // Histórico: filtro por método.
    $("#filtro-metodo").on("change", function () {
      const metodo = $(this).val();
      $("#tabela-doacoes tr[data-metodo]").each(function () {
        $(this).toggle(metodo === "todas" || $(this).data("metodo") === metodo);
      });
    });

    // Utilizadores: pesquisa e filtro de perfil.
    function filtrarUtilizadores() {
      const q = ($("#pesquisa-utilizador").val() || "").toLowerCase();
      const perfil = $("#filtro-perfil").val() || "todos";
      let total = 0;
      $("#tabela-utilizadores tr[data-perfil]").each(function () {
        const texto = ($(this).data("texto") || "").toLowerCase();
        const mostrar = (perfil === "todos" || $(this).data("perfil") === perfil)
          && (!q || texto.indexOf(q) > -1);
        $(this).toggle(mostrar);
        if (mostrar) total++;
      });
      $("#utilizadores-total").text(total);
    }
    $("#pesquisa-utilizador").on("input", filtrarUtilizadores);
    $("#filtro-perfil").on("change", filtrarUtilizadores);
    if ($("#tabela-utilizadores").length) filtrarUtilizadores();
  });

})(jQuery);
