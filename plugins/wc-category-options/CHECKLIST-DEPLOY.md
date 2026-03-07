# ✅ Checklist de Deploy - Produção

## 📦 Pré-Deploy

- [ ] Fazer backup completo do site
- [ ] Fazer backup do banco de dados
- [ ] Testar em ambiente de staging (se disponível)
- [ ] Verificar se WooCommerce está ativo e atualizado
- [ ] Verificar versão do PHP (mínimo 7.4)
- [ ] Verificar versão do WordPress (mínimo 5.0)

---

## 🚀 Deploy dos Arquivos

- [ ] Fazer upload do arquivo `wc-category-options.php` (atualizado)
- [ ] Fazer upload do arquivo `includes/class-wc-cat-options-rest.php` (atualizado)
- [ ] Fazer upload do arquivo `includes/class-wc-cat-options-frontend.php` (atualizado)
- [ ] Verificar permissões dos arquivos (644 para arquivos, 755 para pastas)

---

## 🔄 Ativação do Plugin

- [ ] Acessar WordPress Admin
- [ ] Ir em Plugins > Plugins Instalados
- [ ] Desativar o plugin "WooCommerce Category Options"
- [ ] Ativar novamente o plugin
- [ ] Verificar se não há erros na ativação

**OU via WP-CLI:**
```bash
wp plugin deactivate wc-category-options
wp plugin activate wc-category-options
```

---

## ⚙️ Configuração de Permalinks

- [ ] Acessar Configurações > Links Permanentes
- [ ] Verificar que NÃO está em "Simples"
- [ ] Clicar em "Salvar Alterações"
- [ ] Aguardar confirmação de salvamento

**OU via WP-CLI:**
```bash
wp rewrite flush
```

---

## 🧪 Testes da API

### Teste 1: Health Check
```bash
curl https://seusite.com/wp-json/wcco/v1/health
```

- [ ] Status code: 200
- [ ] Resposta contém: `"status": "ok"`
- [ ] Resposta contém: `"woocommerce_active": true`

### Teste 2: Listar Grupos
```bash
curl https://seusite.com/wp-json/wcco/v1/groups
```

- [ ] Status code: 200
- [ ] Retorna array (mesmo que vazio)
- [ ] Se houver grupos, mostra ID, título e categorias

### Teste 3: Opções de Produto
```bash
curl https://seusite.com/wp-json/wcco/v1/options/[ID_DO_PRODUTO]
```

- [ ] Status code: 200 (se produto existe)
- [ ] Resposta contém: `product_id`, `product_name`, `options`
- [ ] Se produto tem opções, array `options` não está vazio

### Teste 4: Produto Inexistente
```bash
curl https://seusite.com/wp-json/wcco/v1/options/999999
```

- [ ] Status code: 404
- [ ] Resposta contém mensagem de erro

---

## 🌐 Verificação de CORS

### Teste de Headers
```bash
curl -I https://seusite.com/wp-json/wcco/v1/health
```

- [ ] Header presente: `Access-Control-Allow-Origin: *`
- [ ] Header presente: `Access-Control-Allow-Methods: GET, POST, OPTIONS`
- [ ] Header presente: `Access-Control-Allow-Headers: Content-Type, Authorization`

### Teste no Navegador
- [ ] Abrir arquivo `test-api.html`
- [ ] Configurar URL do site
- [ ] Testar Health Check
- [ ] Verificar console do navegador (F12)
- [ ] Não deve haver erros de CORS

---

## 📊 Verificação de Dados

### Produtos
- [ ] Verificar que produtos têm categorias associadas
- [ ] Testar com pelo menos 3 produtos diferentes
- [ ] Verificar produtos de categorias diferentes

### Grupos de Opções
- [ ] Acessar Produtos > Opções Produto
- [ ] Verificar que existem grupos publicados
- [ ] Abrir um grupo e verificar:
  - [ ] Tem categorias selecionadas
  - [ ] Tem campos configurados
  - [ ] Campos têm opções válidas
  - [ ] Status está "Publicado"

---

## 🔧 Integração React

### Configuração
- [ ] Criar arquivo `.env` com `REACT_APP_WP_URL`
- [ ] Instalar axios: `npm install axios`
- [ ] Criar serviço de API (`woocommerceOptionsAPI.js`)
- [ ] Criar hook customizado (`useProductOptions.js`)
- [ ] Criar componente (`ProductOptions.jsx`)

### Testes no Frontend
- [ ] Componente renderiza sem erros
- [ ] Loading aparece durante carregamento
- [ ] Opções são exibidas corretamente
- [ ] Seleção de opções funciona
- [ ] Cálculo de preço está correto
- [ ] Não há erros no console

---

## 🐛 Troubleshooting

### Se Endpoints Retornam 404
- [ ] Desativar e reativar plugin
- [ ] Flush permalinks (Configurações > Links Permanentes > Salvar)
- [ ] Verificar se `.htaccess` está correto
- [ ] Testar com permalink diferente

### Se CORS Está Bloqueado
- [ ] Verificar headers com `curl -I`
- [ ] Adicionar configuração no `.htaccess` (se necessário)
- [ ] Verificar se servidor permite headers customizados
- [ ] Testar com ferramenta online de CORS

### Se Resposta Está Vazia
- [ ] Verificar se produto tem categorias
- [ ] Verificar se grupos estão publicados
- [ ] Verificar se categorias do produto correspondem aos grupos
- [ ] Testar endpoint `/groups` para ver configurações

### Se Há Erro de JSON
- [ ] Editar grupo de opções no admin
- [ ] Reconfigurar campos
- [ ] Salvar novamente
- [ ] Testar endpoint novamente

---

## 📝 Logs e Monitoramento

### Ativar Debug (se necessário)
Adicionar ao `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

### Verificar Logs
- [ ] WordPress: `wp-content/debug.log`
- [ ] Apache: `/var/log/apache2/error.log`
- [ ] Nginx: `/var/log/nginx/error.log`
- [ ] PHP: `/var/log/php-fpm/error.log`

### Monitorar no Navegador
- [ ] Abrir DevTools (F12)
- [ ] Aba Console: verificar erros JavaScript
- [ ] Aba Network: verificar requisições HTTP
- [ ] Verificar status codes e tempos de resposta

---

## ✨ Pós-Deploy

### Validação Final
- [ ] Testar em diferentes navegadores (Chrome, Firefox, Safari)
- [ ] Testar em dispositivos móveis
- [ ] Testar com diferentes produtos
- [ ] Testar com diferentes categorias
- [ ] Verificar performance (tempo de resposta < 1s)

### Documentação
- [ ] Documentar URL da API para equipe
- [ ] Compartilhar exemplos de uso
- [ ] Documentar IDs de produtos de teste
- [ ] Criar guia para adicionar novos grupos

### Backup Pós-Deploy
- [ ] Fazer backup dos arquivos atualizados
- [ ] Fazer backup do banco de dados
- [ ] Documentar versão deployada
- [ ] Registrar data e hora do deploy

---

## 📞 Contatos de Emergência

**Se algo der errado:**

1. **Reverter para versão anterior:**
   - Restaurar backup dos arquivos
   - Desativar plugin
   - Limpar cache

2. **Verificar logs:**
   - WordPress debug.log
   - Logs do servidor
   - Console do navegador

3. **Testar isoladamente:**
   - Desativar outros plugins
   - Ativar tema padrão
   - Testar endpoints diretamente

---

## 🎯 Critérios de Sucesso

Deploy considerado bem-sucedido quando:

- ✅ Todos os endpoints retornam status 200
- ✅ CORS está funcionando sem erros
- ✅ Frontend React consegue buscar opções
- ✅ Opções são exibidas corretamente
- ✅ Cálculo de preço está correto
- ✅ Não há erros nos logs
- ✅ Performance está adequada (< 1s)
- ✅ Funciona em todos os navegadores testados

---

## 📅 Registro de Deploy

**Data:** ___/___/______  
**Hora:** ___:___  
**Responsável:** _________________  
**Versão:** 1.0.0 (Corrigida)  
**Ambiente:** Produção  

**Observações:**
_________________________________________________________________
_________________________________________________________________
_________________________________________________________________

**Assinatura:** _________________

---

**Última atualização:** Março 2026  
**Versão do Checklist:** 1.0
