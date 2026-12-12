/* =========================================================
   Apoia — Dados de demonstração (protótipo)
   Todos os valores são fictícios e servem apenas para as telas.
   ========================================================= */

window.DADOS = {

  /* Categorias usadas nos filtros e nos formulários */
  categorias: [
    { id: "saude",      nome: "Saúde",        icone: "heart" },
    { id: "educacao",   nome: "Educação",     icone: "book" },
    { id: "agua",       nome: "Água",         icone: "drop" },
    { id: "emergencia", nome: "Emergência",   icone: "alert" },
    { id: "ambiente",   nome: "Ambiente",     icone: "leaf" },
    { id: "cultura",    nome: "Cultura",      icone: "music" },
    { id: "emprego",    nome: "Emprego",      icone: "briefcase" },
    { id: "tecnologia", nome: "Tecnologia",   icone: "cpu" }
  ],

  /* Campanhas */
  campanhas: [
    {
      id: "clinica-marracuene",
      titulo: "Clínica móvel para o distrito de Marracuene",
      resumo: "Consultas, testes rápidos e medicação gratuita para 12 comunidades sem posto de saúde.",
      categoria: "saude",
      thumb: 1,
      meta: 850000,
      arrecadado: 612500,
      apoiadores: 218,
      inicio: "2026-11-02",
      prazo: "2027-01-20",
      estado: "aprovada",
      destaque: true,
      criador: { nome: "Associação Viva Saúde", tipo: "Organização", iniciais: "VS", verificado: true, provincia: "Maputo" },
      documentos: ["Plano-de-actividades.pdf", "Orcamento-detalhado.pdf", "Estatutos.pdf"],
      atualizacoes: [
        { data: "2026-12-05", titulo: "Primeira carrinha equipada", texto: "Recebemos a carrinha e iniciámos a adaptação do consultório móvel." },
        { data: "2026-11-18", titulo: "Campanha aprovada", texto: "A campanha foi validada pela equipa de administração da Apoia." }
      ],
      comentarios: 34
    },
    {
      id: "bolsas-matola",
      titulo: "Bolsas de estudo para 30 jovens da Matola",
      resumo: "Pagamento de matrículas, material escolar e transporte durante um ano lectivo.",
      categoria: "educacao",
      thumb: 2,
      meta: 1200000,
      arrecadado: 486000,
      apoiadores: 132,
      inicio: "2026-11-10",
      prazo: "2027-02-15",
      estado: "aprovada",
      destaque: true,
      criador: { nome: "Instituto Esperança", tipo: "Organização", iniciais: "IE", verificado: true, provincia: "Maputo" },
      documentos: ["Lista-de-candidatos.pdf", "Orcamento.pdf"],
      atualizacoes: [
        { data: "2026-11-29", titulo: "Candidaturas encerradas", texto: "Recebemos 187 candidaturas e a selecção está em curso." }
      ],
      comentarios: 21
    },
    {
      id: "poco-chokwe",
      titulo: "Poço de água comunitário em Chókwè",
      resumo: "Perfuração de um poço e instalação de bomba manual para 400 famílias.",
      categoria: "agua",
      thumb: 7,
      meta: 420000,
      arrecadado: 420000,
      apoiadores: 305,
      inicio: "2026-09-14",
      prazo: "2026-12-20",
      estado: "aprovada",
      destaque: true,
      criador: { nome: "Comité da Água de Chókwè", tipo: "Comunidade", iniciais: "CA", verificado: false, provincia: "Gaza" },
      documentos: ["Estudo-hidrogeologico.pdf"],
      atualizacoes: [
        { data: "2026-12-01", titulo: "Meta atingida", texto: "Obrigado a todos. A perfuração começa na próxima semana." }
      ],
      comentarios: 48
    },
    {
      id: "aisha-cirurgia",
      titulo: "Cirurgia cardíaca para a pequena Aisha",
      resumo: "Apoio à cirurgia e internamento de uma criança de 4 anos no Hospital Central.",
      categoria: "emergencia",
      thumb: 5,
      meta: 300000,
      arrecadado: 187500,
      apoiadores: 96,
      inicio: "2026-12-01",
      prazo: "2026-12-28",
      estado: "aprovada",
      destaque: true,
      criador: { nome: "Família Macuácua", tipo: "Particular", iniciais: "FM", verificado: true, provincia: "Maputo" },
      documentos: ["Relatorio-medico.pdf", "Orcamento-hospitalar.pdf"],
      atualizacoes: [
        { data: "2026-12-03", titulo: "Exames concluídos", texto: "A data da cirurgia foi marcada para 5 de Janeiro." }
      ],
      comentarios: 67
    },
    {
      id: "reciclagem-maputo",
      titulo: "Startup de reciclagem de plástico",
      resumo: "Aquisição de uma máquina de trituração para transformar plástico em matéria-prima.",
      categoria: "ambiente",
      thumb: 6,
      meta: 950000,
      arrecadado: 268000,
      apoiadores: 61,
      inicio: "2026-11-22",
      prazo: "2027-03-01",
      estado: "aprovada",
      destaque: false,
      criador: { nome: "EcoMaputo Lda.", tipo: "Empresa", iniciais: "EM", verificado: false, provincia: "Maputo" },
      documentos: ["Plano-de-negocios.pdf"],
      atualizacoes: [],
      comentarios: 12
    },
    {
      id: "biblioteca-inhambane",
      titulo: "Ampliação da biblioteca de Inhambane",
      resumo: "Construção de uma sala de leitura infantil e compra de 800 livros.",
      categoria: "educacao",
      thumb: 4,
      meta: 680000,
      arrecadado: 136000,
      apoiadores: 44,
      inicio: "2026-11-28",
      prazo: "2027-02-10",
      estado: "aprovada",
      destaque: false,
      criador: { nome: "Amigos da Biblioteca", tipo: "Organização", iniciais: "AB", verificado: true, provincia: "Inhambane" },
      documentos: ["Projecto-arquitectura.pdf"],
      atualizacoes: [],
      comentarios: 8
    },
    {
      id: "costura-xai-xai",
      titulo: "Formação de 50 mulheres em costura",
      resumo: "Curso de 6 meses, máquinas e kit de arranque para pequenos negócios.",
      categoria: "emprego",
      thumb: 3,
      meta: 540000,
      arrecadado: 216000,
      apoiadores: 73,
      inicio: "2026-11-05",
      prazo: "2027-01-31",
      estado: "aprovada",
      destaque: false,
      criador: { nome: "Associação Mulher Activa", tipo: "Organização", iniciais: "MA", verificado: true, provincia: "Gaza" },
      documentos: ["Programa-do-curso.pdf"],
      atualizacoes: [],
      comentarios: 15
    },
    {
      id: "grupo-gwaza",
      titulo: "Equipamento para o grupo de dança Gwaza",
      resumo: "Sons, trajes tradicionais e transporte para representar Maputo num festival regional.",
      categoria: "cultura",
      thumb: 8,
      meta: 185000,
      arrecadado: 92500,
      apoiadores: 39,
      inicio: "2026-12-02",
      prazo: "2027-01-15",
      estado: "aprovada",
      destaque: false,
      criador: { nome: "Grupo Cultural Gwaza", tipo: "Colectivo", iniciais: "GG", verificado: false, provincia: "Maputo" },
      documentos: [],
      atualizacoes: [],
      comentarios: 6
    },

    /* --- Campanhas ainda por validar (fila do administrador) --- */
    {
      id: "radio-comunitaria",
      titulo: "Rádio comunitária de Nampula",
      resumo: "Montagem de um estúdio e formação de 10 jovens locais em jornalismo radiofónico.",
      categoria: "cultura",
      thumb: 2,
      meta: 750000,
      arrecadado: 0,
      apoiadores: 0,
      inicio: "2026-12-07",
      prazo: "2027-02-28",
      estado: "pendente",
      destaque: false,
      submetida: "2026-12-08 09:12",
      criador: { nome: "Centro Juvenil de Nampula", tipo: "Organização", iniciais: "CJ", verificado: false, provincia: "Nampula" },
      documentos: ["Projecto-tecnico.pdf", "Orcamento.pdf", "Estatutos.pdf"],
      atualizacoes: [],
      comentarios: 0
    },
    {
      id: "mercado-horticolas",
      titulo: "Mercado de hortícolas para 20 produtores",
      resumo: "Construção de bancas cobertas e sistema simples de conservação no distrito de Manhiça.",
      categoria: "emprego",
      thumb: 8,
      meta: 620000,
      arrecadado: 0,
      apoiadores: 0,
      inicio: "2026-12-06",
      prazo: "2027-03-15",
      estado: "pendente",
      destaque: false,
      submetida: "2026-12-09 08:40",
      criador: { nome: "Cooperativa Terra Boa", tipo: "Cooperativa", iniciais: "TB", verificado: false, provincia: "Maputo" },
      documentos: ["Plano-de-obra.pdf", "Orcamento.pdf"],
      atualizacoes: [],
      comentarios: 0
    },
    {
      id: "kit-solar-escolas",
      titulo: "Kits solares para 8 escolas rurais",
      resumo: "Painéis solares e baterias para iluminação de salas e carregamento de equipamento.",
      categoria: "tecnologia",
      thumb: 7,
      meta: 1400000,
      arrecadado: 0,
      apoiadores: 0,
      inicio: "2026-12-05",
      prazo: "2027-04-01",
      estado: "pendente",
      destaque: false,
      submetida: "2026-12-09 10:05",
      criador: { nome: "Luz para Todos", tipo: "Organização", iniciais: "LT", verificado: true, provincia: "Zambézia" },
      documentos: ["Especificacoes-tecnicas.pdf", "Orcamento.pdf", "Cartas-de-parceria.pdf"],
      atualizacoes: [],
      comentarios: 0
    },
    {
      id: "curso-programacao",
      titulo: "Curso intensivo de programação web",
      resumo: "Formação de 40 jovens em HTML, CSS, JavaScript e PHP durante 3 meses.",
      categoria: "tecnologia",
      thumb: 4,
      meta: 480000,
      arrecadado: 0,
      apoiadores: 0,
      inicio: "2026-11-30",
      prazo: "2027-01-30",
      estado: "rejeitada",
      destaque: false,
      submetida: "2026-11-30 15:22",
      motivo: "O orçamento apresentado não discrimina os custos de formadores e equipamento.",
      criador: { nome: "CodeMaputo", tipo: "Empresa", iniciais: "CM", verificado: false, provincia: "Maputo" },
      documentos: ["Programa.pdf"],
      atualizacoes: [],
      comentarios: 0
    },
    {
      id: "horta-escolar",
      titulo: "Horta escolar da Escola 24 de Julho",
      resumo: "Sistema de rega, sementes e formação para a horta pedagógica da escola.",
      categoria: "ambiente",
      thumb: 6,
      meta: 95000,
      arrecadado: 95000,
      apoiadores: 58,
      inicio: "2026-08-12",
      prazo: "2026-11-30",
      estado: "encerrada",
      destaque: false,
      criador: { nome: "Escola 24 de Julho", tipo: "Instituição", iniciais: "EJ", verificado: true, provincia: "Maputo" },
      documentos: ["Relatorio-final.pdf"],
      atualizacoes: [
        { data: "2026-12-02", titulo: "Prestação de contas publicada", texto: "Todas as despesas foram documentadas e o relatório final está disponível." }
      ],
      comentarios: 23
    }
  ],

  /* Doações do apoiador autenticado (histórico) */
  doacoes: [
    { id: "D-2026-0142", campanha: "clinica-marracuene", valor: 2500, data: "2026-12-06", metodo: "M-Pesa", estado: "Confirmada", anonima: false },
    { id: "D-2026-0138", campanha: "aisha-cirurgia",  valor: 1000, data: "2026-12-04", metodo: "e-Mola", estado: "Confirmada", anonima: false },
    { id: "D-2026-0121", campanha: "bolsas-matola",    valor: 5000, data: "2026-11-28", metodo: "Transferência", estado: "Confirmada", anonima: true },
    { id: "D-2026-0098", campanha: "poco-chokwe",      valor: 1500, data: "2026-11-15", metodo: "M-Pesa", estado: "Confirmada", anonima: false },
    { id: "D-2026-0071", campanha: "costura-xai-xai",  valor: 750,  data: "2026-10-30", metodo: "Cartão", estado: "Confirmada", anonima: false }
  ],

  /* Utilizadores (gestão do administrador) */
  utilizadores: [
    { id: "USR-001", nome: "Ana Chissano",        email: "ana.chissano@mail.mz",      perfil: "Apoiador",  provincia: "Maputo",    estado: "activo",  registo: "2026-10-02" },
    { id: "USR-002", nome: "Associação Viva Saúde", email: "geral@vivasaude.org.mz",  perfil: "Criador",   provincia: "Maputo",    estado: "activo",  registo: "2026-09-21" },
    { id: "USR-003", nome: "Instituto Esperança",  email: "info@iesperanca.org.mz",   perfil: "Criador",   provincia: "Maputo",    estado: "activo",  registo: "2026-09-30" },
    { id: "USR-004", nome: "Carlos Nhaca",         email: "carlos.nhaca@mail.mz",     perfil: "Apoiador",  provincia: "Gaza",      estado: "bloqueado", registo: "2026-10-14" },
    { id: "USR-005", nome: "Comité da Água de Chókwè", email: "comite@agua-chokwe.mz", perfil: "Criador",   provincia: "Gaza",      estado: "activo",  registo: "2026-08-19" },
    { id: "USR-006", nome: "Família Macuácua",     email: "familia.macuacua@mail.mz", perfil: "Criador",   provincia: "Maputo",    estado: "activo",  registo: "2026-11-27" },
    { id: "USR-007", nome: "EcoMaputo Lda.",       email: "geral@ecomaputo.co.mz",    perfil: "Criador",   provincia: "Maputo",    estado: "activo",  registo: "2026-11-15" },
    { id: "USR-008", nome: "Teresa Mabjaia",       email: "teresa.mabjaia@mail.mz",   perfil: "Apoiador",  provincia: "Sofala",    estado: "activo",  registo: "2026-11-03" },
    { id: "USR-009", nome: "Centro Juvenil de Nampula", email: "cj.nampula@mail.mz",   perfil: "Criador",   provincia: "Nampula",   estado: "pendente", registo: "2026-12-08" },
    { id: "USR-010", nome: "CodeMaputo",           email: "contacto@codemaputo.mz",   perfil: "Criador",   provincia: "Maputo",    estado: "activo",  registo: "2026-11-25" }
  ],

  /* Contribuições recentes mostradas na campanha em destaque */
  contribuicoes: [
    { nome: "Ana C.",       valor: 2500, data: "Há 2 horas",     anonima: false },
    { nome: "Anónimo",      valor: 500,  data: "Há 5 horas",     anonima: true  },
    { nome: "Teresa M.",    valor: 1000, data: "Ontem",          anonima: false },
    { nome: "Grupo 24/7",   valor: 10000, data: "Há 2 dias",     anonima: false },
    { nome: "Anónimo",      valor: 200,  data: "Há 3 dias",      anonima: true  }
  ],

  /* Série mensal para os gráficos do administrador (em milhares de MT) */
  arrecadacaoMensal: [
    { mes: "Jul", valor: 320 },
    { mes: "Ago", valor: 480 },
    { mes: "Set", valor: 610 },
    { mes: "Out", valor: 540 },
    { mes: "Nov", valor: 860 },
    { mes: "Dez", valor: 1120 }
  ],

  /* Conta autenticada do protótipo */
  sessao: {
    nome: "Edmundo Mapotere",
    email: "edmundo.mapotere@mail.mz",
    perfil: "Administrador",
    iniciais: "EM"
  }
};
