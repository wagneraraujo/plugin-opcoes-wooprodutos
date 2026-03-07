# 🚀 Guia de Correção e Deploy em Produção

## ✅ Correções Implementadas

### Problemas Identificados e Resolvidos:

1. **CORS (Cross-Origin Resource Sharing)**
   - ❌ Problema: Frontend React não conseguia acessar a API
   - ✅ Solução: Adicionados headers CORS automáticos nos endpoints

2. **Rewrite Rules não registradas**
   - ❌ Problema: Endpoints retornavam 404
   - ✅ Solução: Adicionado flush de rewrite rules na ativação do plugin

3. **Método não acessível**
   - ❌ Problema: Classe REST tentava acessar método privado
   - ✅ Solução: Implementado método próprio na classe REST

4. **Falta de validação e tratamento de erros**
   - ❌ Problema: Erros não eram tratados adequadamente
   - ✅ Solução: Adicionada validação completa e mensagens de erro estruturadas

5. **Dificuldade de debug**
   - ❌ Problema: Não havia forma de testar se a API estava funcionando
   - ✅ Solução: Adicionados endpoints de health check e listagem de grupos

---

## 📋 Checklist de Deploy

### Passo 1: Fazer Upload dos Arquivos Corrigidos

Faça upload dos seguintes arquivos para o servidor de produção:

```
wc-category-options/
├── wc-category-options.php (ATUALIZADO)
├── includes/
│   └── class-wc-cat-options-rest.php (ATUALIZADO)
│   └── class-wc-cat-options-frontend.php (ATUALIZADO)
```

### Passo 2: Reativar o Plugin

**Opção A - Via WordPress Admin:**
1. Acesse: `Plugins > Plugins Instalados`
2. Desative o plugin "WooCommerce Category Options"
3. Ative novamente o plugin

**Opção B - Via WP-CLI (se disponível):**
```bash
wp plugin deactivate wc-category-options
wp plugin activate wc-category-options
```

### Passo 3: Verificar Permalinks

1. Acesse: `Configurações > Links Permanentes`
2. Certifique-se de que NÃO está em "Simples"
3. Clique em "Salvar Alterações" (mesmo sem mudar nada)

### Passo 4: Testar a API

**Teste 1 - Health Check:**
```bash
curl https://seusite.com/wp-json/wcco/v1/health
```

Resposta esperada:
```json
{
  "status": "ok",
  "plugin": "WooCommerce Category Options",
  "version": "1.0.0",
  "woocommerce_active": true,
  "timestamp": "2026-03-07 10:30:00"
}
```

**Teste 2 - Listar Grupos:**
```bash
curl https://seusite.com/wp-json/wcco/v1/groups
```

**Teste 3 - Opções de Produto:**
```bash
curl https://seusite.com/wp-json/wcco/v1/options/123
```
(Substitua 123 pelo ID de um produto real)

### Passo 5: Testar no Frontend React

Use o arquivo `test-api.html` incluído para testar visualmente:

1. Abra o arquivo `test-api.html` no navegador
2. Configure a URL do seu site
3. Teste cada endpoint
4. Verifique se não há erros de CORS no console

---

## 🔧 Configuração no React

### Exemplo de Serviço API:

```javascript
// services/woocommerceApi.js
import axios from 'axios';

const API_BASE = process.env.REACT_APP_WP_URL + '/wp-json/wcco/v1';

export const woocommerceOptionsAPI = {
  // Health check
  checkHealth: async () => {
    try {
      const { data } = await axios.get(`${API_BASE}/health`);
      return data.status === 'ok';
    } catch (error) {
      console.error('API Health Check falhou:', error);
      return false;
    }
  },

  // Obter opções do produto
  getProductOptions: async (productId) => {
    try {
      const { data } = await axios.get(`${API_BASE}/options/${productId}`);
      return data;
    } catch (error) {
      if (error.response?.status === 404) {
        throw new Error('Produto não encontrado');
      }
      throw new Error('Erro ao buscar opções do produto');
    }
  },

  // Listar grupos (útil para debug)
  getGroups: async () => {
    try {
      const { data } = await axios.get(`${API_BASE}/groups`);
      return data;
    } catch (error) {
      console.error('Erro ao listar grupos:', error);
      return [];
    }
  }
};
```

### Exemplo de Componente React:

```javascript
import React, { useEffect, useState } from 'react';
import { woocommerceOptionsAPI } from './services/woocommerceApi';

function ProductOptions({ productId }) {
  const [options, setOptions] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchOptions = async () => {
      try {
        setLoading(true);
        const data = await woocommerceOptionsAPI.getProductOptions(productId);
        
        if (data.has_options) {
          setOptions(data.options);
        } else {
          setOptions([]);
        }
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    };

    if (productId) {
      fetchOptions();
    }
  }, [productId]);

  if (loading) return <div>Carregando opções...</div>;
  if (error) return <div>Erro: {error}</div>;
  if (!options || options.length === 0) return null;

  return (
    <div className="product-options">
      {options.map((field, index) => (
        <div key={index} className="option-field">
          <label>
            {field.title}
            {field.required && <span className="required">*</span>}
          </label>
          
          {field.type === 'select' && (
            <select required={field.required}>
              <option value="">Escolha uma opção</option>
              {field.options.map((opt, i) => (
                <option key={i} value={opt.label}>
                  {opt.label}
                  {opt.price > 0 && ` (+R$ ${opt.price})`}
                </option>
              ))}
            </select>
          )}

          {field.type === 'radio' && (
            <div className="radio-group">
              {field.options.map((opt, i) => (
                <label key={i}>
                  <input 
                    type="radio" 
                    name={`option_${index}`}
                    value={opt.label}
                    required={field.required}
                  />
                  {opt.label}
                  {opt.price > 0 && ` (+R$ ${opt.price})`}
                </label>
              ))}
            </div>
          )}

          {field.type === 'image_swatch' && (
            <div className="swatch-group">
              {field.options.map((opt, i) => (
                <label key={i} className="swatch">
                  <input 
                    type="radio" 
                    name={`option_${index}`}
                    value={opt.label}
                    required={field.required}
                  />
                  {opt.image && (
                    <img src={opt.image} alt={opt.label} />
                  )}
                  <span>{opt.label}</span>
                </label>
              ))}
            </div>
          )}
        </div>
      ))}
    </div>
  );
}

export default ProductOptions;
```

---

## 🐛 Troubleshooting

### Problema: Erro 404 nos endpoints

**Causa:** Rewrite rules não foram registradas

**Solução:**
1. Desative e reative o plugin
2. Vá em Configurações > Links Permanentes e clique em Salvar
3. Se persistir, execute via WP-CLI:
   ```bash
   wp rewrite flush
   ```

---

### Problema: Erro de CORS no navegador

**Sintoma:** Console mostra erro tipo:
```
Access to fetch at 'https://...' from origin 'https://...' has been blocked by CORS policy
```

**Solução 1 - Verificar se os headers estão sendo enviados:**
```bash
curl -I https://seusite.com/wp-json/wcco/v1/health
```

Deve mostrar:
```
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, OPTIONS
```

**Solução 2 - Adicionar ao .htaccess (se necessário):**
```apache
<IfModule mod_headers.c>
    <FilesMatch "\.(php)$">
        Header set Access-Control-Allow-Origin "*"
        Header set Access-Control-Allow-Methods "GET, POST, OPTIONS"
        Header set Access-Control-Allow-Headers "Content-Type, Authorization"
    </FilesMatch>
</IfModule>
```

---

### Problema: Resposta vazia (options: [])

**Causas possíveis:**
1. Produto não tem categorias associadas
2. Não existem grupos de opções para essas categorias
3. Grupos de opções não estão publicados

**Como verificar:**

1. **Verificar categorias do produto:**
   - Edite o produto no WordPress
   - Verifique se tem categorias marcadas

2. **Verificar grupos de opções:**
   - Acesse: Produtos > Opções Produto
   - Verifique se existem grupos publicados
   - Edite um grupo e verifique se tem categorias selecionadas

3. **Testar endpoint de grupos:**
   ```bash
   curl https://seusite.com/wp-json/wcco/v1/groups
   ```
   
   Deve retornar lista de grupos com suas categorias

---

### Problema: Erro de JSON inválido

**Causa:** Campos salvos incorretamente no banco de dados

**Solução:**
1. Edite o grupo de opções no WordPress Admin
2. Reconfigure os campos
3. Salve novamente
4. Teste o endpoint

---

## 📊 Monitoramento

### Logs para Verificar:

1. **Logs do WordPress:**
   ```
   wp-content/debug.log
   ```

2. **Logs do servidor (Apache/Nginx):**
   ```
   /var/log/apache2/error.log
   /var/log/nginx/error.log
   ```

3. **Console do navegador:**
   - Abra DevTools (F12)
   - Aba Console: erros JavaScript
   - Aba Network: requisições HTTP

---

## ✨ Novos Recursos Adicionados

### 1. Endpoint de Health Check
- **URL:** `/wp-json/wcco/v1/health`
- **Uso:** Verificar se a API está funcionando
- **Ideal para:** Monitoramento, testes automatizados

### 2. Endpoint de Listagem de Grupos
- **URL:** `/wp-json/wcco/v1/groups`
- **Uso:** Ver todos os grupos configurados
- **Ideal para:** Debug, verificar configurações

### 3. Resposta Estruturada
Agora a API retorna informações completas:
```json
{
  "product_id": 123,
  "product_name": "Nome do Produto",
  "product_price": "99.90",
  "has_options": true,
  "options": [...]
}
```

### 4. CORS Automático
Headers CORS são adicionados automaticamente, sem necessidade de configuração adicional.

---

## 📞 Suporte

Se após seguir todos os passos ainda houver problemas:

1. Verifique os logs do WordPress
2. Teste com o arquivo `test-api.html`
3. Use o endpoint `/health` para verificar status
4. Use o endpoint `/groups` para verificar configurações

---

## 🎯 Resumo Rápido

```bash
# 1. Upload dos arquivos corrigidos
# 2. Reativar plugin
wp plugin deactivate wc-category-options && wp plugin activate wc-category-options

# 3. Flush permalinks
wp rewrite flush

# 4. Testar
curl https://seusite.com/wp-json/wcco/v1/health

# 5. Integrar no React
# Ver exemplos de código acima
```

---

**Versão:** 1.0.0 (Corrigida)  
**Data:** Março 2026  
**Status:** ✅ Pronto para produção
