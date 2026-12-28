<?php
/* Configuração da recuperação de password.
   - modoEntrega:
       'auto'  tenta enviar por mail(); se falhar, pode devolver o link (ambiente local);
       'email' só envia por mail() e nunca devolve o link;
       'local' não tenta enviar e devolve o link para testes locais.
   - exporLinkEmDesenvolvimento: em produção deve ser false; true permite
     concluir a recuperação quando não existe servidor de e-mail configurado.
   - urlBase: endereço público da raiz do projecto (ex.: https://apoia.mz/).
     Se ficar vazio, é calculado a partir do pedido actual. */

return [
    "modoEntrega" => "auto",
    "exporLinkEmDesenvolvimento" => true,
    "remetente" => "no-reply@apoia.mz",
    "validadeMinutos" => 30,
    "urlBase" => "",
];
