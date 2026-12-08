# Roadmap

O Hub Marketplaces centraliza o estoque e o financeiro das vendas no **Mercado Livre**, na **Shopee** e no
**TikTok Shop**. O problema principal é o estoque não sincronizar entre os canais: uma venda em um canal não
atualiza os outros. O segundo é a falta de uma visão consolidada de lucro.

## Decisões de negócio

- **Empresa MEI** (SIMEI): não há crédito de imposto, então o custo de compra é o valor total pago, com frete,
  IPI e ICMS-ST rateados.
- **Uma empresa só** (sem multiempresa) e **uma conta por marketplace**.
- **Sem fulfillment** por enquanto: tudo sai do depósito próprio. A tabela `depositos` já está pronta para o futuro.
- **Kits** são SKUs sem saldo próprio. O disponível e o custo vêm dos componentes, e vendas, cancelamentos e
  devoluções são distribuídos entre eles.
- **Entradas de estoque** vêm das NF-e de compra, buscadas na SEFAZ com o certificado A1. O lançamento manual
  é só uma opção extra.
- **NF-e de venda** é emitida dentro de cada marketplace. O hub não emite nota.
- **Anúncios** continuam sendo criados à mão nas plataformas. O hub importa os anúncios e os liga aos SKUs
  pelo código, sem criar anúncios por enquanto.

## Feito

- [x] Catálogo: produtos com variações (SKUs) e kits.
- [x] Estoque: `EstoqueService` com entradas, saídas, ajustes, custo médio ponderado e disponível dos kits.
- [x] NF-e de entrada:
  - [x] busca automática na SEFAZ (distribuição de DF-e) com o certificado A1 e Ciência da Operação automática;
  - [x] conferência: cada item da nota ligado a um SKU pela memória do fornecedor ou pelo GTIN, com fator de
    conversão de unidade;
  - [x] recebimento: cria a compra e dá entrada no estoque pelo custo médio;
  - [x] importação manual de XML.
- [x] CI mínimo no GitHub Actions (enquanto não há produção).

## Próximos passos

### 1. Mercado Livre: conexão e anúncios (fase 2)

- [ ] Criar o app em [developers.mercadolivre.com.br](https://developers.mercadolivre.com.br) com a conta
  da loja.
- [ ] Conectar a conta pelo login do Mercado Livre (OAuth), com a tabela `contas_marketplace` e os tokens
  criptografados. O scheduler renova o token.
- [ ] Importar anúncios e variações e ligar cada um ao SKU pelo `SELLER_SKU`.
- [ ] Tela de vínculo manual para os anúncios sem código, com estoque de segurança por anúncio.

### 2. Vendas e sincronização de estoque (fase 3)

- [ ] Buscar pedidos por polling no scheduler. Webhook só quando houver URL pública com HTTPS; em
  desenvolvimento, usar um túnel.
- [ ] Gravar `pedidos` e `pedido_itens`. Cada venda dá baixa pelo `EstoqueService::saida`, que explode os kits.
- [ ] Cancelamentos e devoluções devolvem o estoque.
- [ ] Enviar o disponível atualizado para todos os anúncios ligados ao SKU. É isso que resolve o problema
  principal.

### 3. Shopee e TikTok Shop

- [ ] Pedir o acesso de desenvolvedor **o quanto antes**, porque a aprovação costuma demorar.
- [ ] Repetir o modelo do Mercado Livre:
  - Shopee: ligação por `item_sku` e `model_sku`;
  - TikTok Shop: ligação por `seller_sku`.

### 4. Financeiro (fase 4)

- [ ] Lucro por venda e por período: valor líquido recebido, menos custo dos produtos, menos imposto (o DAS
  fixo do MEI).
- [ ] Repasses dos marketplaces, lançamentos e categorias financeiras.
- [ ] Alerta de proximidade do limite de faturamento do MEI.

## Pendências menores das notas de entrada

- [ ] Testar com o certificado A1 real. O OpenSSL 3 pode recusar `.pfx` antigo; nesse caso, reexportar o
  certificado.
- [ ] Enviar a Confirmação da Operação (evento 210200) ao receber a nota.
- [ ] Aceitar `.zip` no upload de XML.
- [ ] Verificar a assinatura digital do XML importado manualmente.

## Antes de publicar

- [ ] Contratar a hospedagem e o domínio e seguir o [DEPLOY-HOSTGATOR.md](DEPLOY-HOSTGATOR.md).
- [ ] Ampliar o CI (e criar o CD) só quando for publicar.
