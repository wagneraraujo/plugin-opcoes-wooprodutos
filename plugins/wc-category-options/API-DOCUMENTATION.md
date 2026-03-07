# WooCommerce Category Options - Documentação da API REST

## Correções Implementadas

### Problemas Resolvidos:
1. ✅ Adicionado suporte a CORS para requisições cross-origin
2. ✅ Implementado flush de rewrite rules na ativação/desativação
3. ✅ Criado método privado para obter opções (evita dependências)
4. ✅ Adicionado endpoint de health check
5. ✅ Adicionado endpoint para listar grupos de opções
6. ✅ Melhorado tratamento de erros e validação
7. ✅ Resposta da API mais estruturada com informações do produto

## Endpoints Disponíveis

### 1. Health Check
**Endpoint:** `GET /wp-json/wcco/v1/health`

**Descrição:** Verifica se a API está funcionando

**Exemplo de Requisição:**
```bash
curl https://seusite.com/wp-json/wcco/v1/health
```

**Resposta:**
```json
{
  "status": "ok",
  "plugin": "WooCommerce Category Options",
  "version": "1.0.0",
  "woocommerce_active": true,
  "timestamp": "2026-03-07 10:30:00"
}
```

---

### 2. Obter Opções de um Produto
**Endpoint:** `GET /wp-json/wcco/v1/options/{product_id}`

**Descrição:** Retorna todas as opções customizadas de um produto específico

**Parâmetros:**
- `product_id` (obrigatório): ID do produto WooCommerce

**Exemplo de Requisição:**
```bash
curl https://seusite.com/wp-json/wcco/v1/options/123
```

**Resposta de Sucesso:**
```json
{
  "product_id": 123,
  "product_name": "Nome do Produto",
  "product_price": "99.90",
  "has_options": true,
  "options": [
    {
      "title": "Escolha o Tamanho",
      "type": "select",
      "required": true,
      "options": [
        {
          "label": "Pequeno",
          "price": "0"
        },
        {
          "label": "Médio",
          "price": "10"
        },
        {
          "label": "Grande",
          "price": "20"
        }
      ]
    }
  ]
}
```

**Resposta de Erro (Produto não encontrado):**
```json
{
  "code": "no_product",
  "message": "Produto não encontrado",
  "data": {
    "status": 404
  }
}
```

---

### 3. Listar Grupos de Opções
**Endpoint:** `GET /wp-json/wcco/v1/groups`

**Descrição:** Lista todos os grupos de opções configurados (útil para debug)

**Exemplo de Requisição:**
```bash
curl https://seusite.com/wp-json/wcco/v1/groups
```

**Resposta:**
```json
[
  {
    "id": 45,
    "title": "Opções de Tamanho",
    "categories": [12, 15, 18],
    "fields_count": 2
  },
  {
    "id": 46,
    "title": "Opções de Cor",
    "categories": [12],
    "fields_count": 1
  }
]
```

---

## Uso no React/Frontend

### Exemplo com Fetch API:

```javascript
// Health Check
async function checkAPIHealth() {
  try {
    const response = await fetch('https://seusite.com/wp-json/wcco/v1/health');
    const data = await response.json();
    console.log('API Status:', data.status);
    return data.status === 'ok';
  } catch (error) {
    console.error('Erro ao verificar API:', error);
    return false;
  }
}

// Obter opções do produto
async function getProductOptions(productId) {
  try {
    const response = await fetch(
      `https://seusite.com/wp-json/wcco/v1/options/${productId}`
    );
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const data = await response.json();
    return data;
  } catch (error) {
    console.error('Erro ao buscar opções:', error);
    return null;
  }
}

// Uso
const productOptions = await getProductOptions(123);
if (productOptions && productOptions.has_options) {
  console.log('Opções disponíveis:', productOptions.options);
}
```

### Exemplo com Axios:

```javascript
import axios from 'axios';

const API_BASE = 'https://seusite.com/wp-json/wcco/v1';

// Obter opções do produto
export const getProductOptions = async (productId) => {
  try {
    const { data } = await axios.get(`${API_BASE}/options/${productId}`);
    return data;
  } catch (error) {
    if (error.response?.status === 404) {
      console.error('Produto não encontrado');
    } else {
      console.error('Erro na API:', error.message);
    }
    throw error;
  }
};

// Health check
export const checkHealth = async () => {
  try {
    const { data } = await axios.get(`${API_BASE}/health`);
    return data.status === 'ok';
  } catch (error) {
    return false;
  }
};
```

---

## Passos para Ativar em Produção

### 1. Reativar o Plugin
Para garantir que os endpoints sejam registrados corretamente:

```bash
# Via WP-CLI (se disponível)
wp plugin deactivate wc-category-options
wp plugin activate wc-category-options

# Ou manualmente no WordPress Admin:
# Plugins > Desativar > Ativar
```

### 2. Verificar Permalinks
Certifique-se de que os permalinks estão configurados corretamente:

1. Acesse: **Configurações > Links Permanentes**
2. Escolha qualquer opção EXCETO "Simples"
3. Clique em "Salvar Alterações"

### 3. Testar a API
```bash
# Teste básico
curl https://seusite.com/wp-json/wcco/v1/health

# Teste com produto específico (substitua 123 pelo ID real)
curl https://seusite.com/wp-json/wcco/v1/options/123
```

### 4. Verificar CORS (se necessário)
Se ainda houver problemas de CORS, adicione ao `.htaccess`:

```apache
<IfModule mod_headers.c>
    Header set Access-Control-Allow-Origin "*"
    Header set Access-Control-Allow-Methods "GET, POST, OPTIONS"
    Header set Access-Control-Allow-Headers "Content-Type, Authorization"
</IfModule>
```

### 5. Debug
Se a API não funcionar, verifique:

1. **WooCommerce está ativo?**
2. **Permalinks configurados?**
3. **Plugin ativado?**
4. **Produtos têm categorias associadas?**
5. **Grupos de opções estão publicados?**

---

## Troubleshooting

### Erro 404 nos endpoints
- Desative e reative o plugin
- Vá em Configurações > Links Permanentes e clique em Salvar

### CORS bloqueado
- Verifique se os headers CORS estão sendo enviados
- Adicione configuração no `.htaccess` se necessário

### Resposta vazia
- Verifique se o produto tem categorias
- Verifique se existem grupos de opções publicados para essas categorias
- Use o endpoint `/groups` para listar os grupos disponíveis

### Erro de JSON
- Verifique se os campos foram salvos corretamente no admin
- Teste o endpoint `/health` primeiro

---

## Suporte

Para mais informações ou problemas, verifique:
- Logs do WordPress: `wp-content/debug.log`
- Console do navegador para erros CORS
- Network tab para ver requisições HTTP
