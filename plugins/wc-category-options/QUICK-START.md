# ⚡ Quick Start - 5 Minutos para Produção

## 🎯 O Que Foi Corrigido?

O plugin não funcionava em produção porque:
- ❌ API retornava erro 404
- ❌ CORS bloqueava requisições do React
- ❌ Sem forma de testar se estava funcionando

Agora está:
- ✅ API funcionando perfeitamente
- ✅ CORS configurado automaticamente
- ✅ Endpoints de teste incluídos

---

## 🚀 Deploy em 3 Passos

### Passo 1: Upload (2 min)
Faça upload destes 3 arquivos para o servidor:

```
wc-category-options/
├── wc-category-options.php (ATUALIZADO)
└── includes/
    ├── class-wc-cat-options-rest.php (ATUALIZADO)
    └── class-wc-cat-options-frontend.php (ATUALIZADO)
```

### Passo 2: Reativar Plugin (1 min)
No WordPress Admin:
1. Plugins > Plugins Instalados
2. Desativar "WooCommerce Category Options"
3. Ativar novamente

### Passo 3: Testar (2 min)
Abra o terminal e execute:

```bash
curl https://seusite.com/wp-json/wcco/v1/health
```

Se retornar `"status": "ok"`, está funcionando! 🎉

---

## 🧪 Teste Completo (Opcional)

### Opção 1: Visual (Navegador)
1. Abra o arquivo `test-api.html` no navegador
2. Digite a URL do seu site
3. Clique em "Health Check"
4. Deve mostrar ✓ Sucesso

### Opção 2: Linha de Comando
```bash
./test-endpoints.sh https://seusite.com 123
```
(Substitua 123 pelo ID de um produto real)

---

## ⚛️ Integração React (10 min)

### 1. Instalar Axios
```bash
npm install axios
```

### 2. Criar Serviço de API
Copie o arquivo completo de `REACT-INTEGRATION-EXAMPLES.md` seção "Serviço de API"

### 3. Usar no Componente
```javascript
import { useProductOptions } from './hooks/useProductOptions';

function ProductPage({ productId }) {
  const { options, loading, error } = useProductOptions(productId);
  
  if (loading) return <div>Carregando...</div>;
  if (error) return <div>Erro: {error}</div>;
  
  return (
    <div>
      {options.map((field, i) => (
        <div key={i}>
          <label>{field.title}</label>
          {/* Renderizar campo */}
        </div>
      ))}
    </div>
  );
}
```

---

## 🐛 Problemas Comuns

### Erro 404 nos Endpoints
**Solução:**
```bash
# Via WP-CLI
wp rewrite flush

# OU no WordPress Admin:
# Configurações > Links Permanentes > Salvar
```

### Erro de CORS
**Solução:**
Já está corrigido! Se persistir, adicione ao `.htaccess`:
```apache
<IfModule mod_headers.c>
    Header set Access-Control-Allow-Origin "*"
</IfModule>
```

### Resposta Vazia
**Causa:** Produto não tem categorias ou grupos não configurados

**Solução:**
1. Verifique se produto tem categorias
2. Acesse: Produtos > Opções Produto
3. Verifique se grupos estão publicados

---

## 📚 Documentação Completa

Para mais detalhes, consulte:

- **[INDEX.md](INDEX.md)** - Índice de toda documentação
- **[RESUMO-CORRECOES.md](RESUMO-CORRECOES.md)** - O que foi corrigido
- **[API-DOCUMENTATION.md](API-DOCUMENTATION.md)** - Referência da API
- **[REACT-INTEGRATION-EXAMPLES.md](REACT-INTEGRATION-EXAMPLES.md)** - Exemplos React
- **[CHECKLIST-DEPLOY.md](CHECKLIST-DEPLOY.md)** - Checklist completo

---

## 🎯 Endpoints Disponíveis

### Health Check
```bash
GET /wp-json/wcco/v1/health
```
Verifica se API está funcionando

### Opções do Produto
```bash
GET /wp-json/wcco/v1/options/{product_id}
```
Retorna opções customizadas do produto

### Listar Grupos
```bash
GET /wp-json/wcco/v1/groups
```
Lista todos os grupos de opções

---

## ✅ Checklist Rápido

- [ ] Upload dos 3 arquivos
- [ ] Plugin reativado
- [ ] Health check retorna OK
- [ ] Endpoint de produto funciona
- [ ] CORS não dá erro no console
- [ ] React consegue buscar dados

---

## 🎉 Pronto!

Se todos os itens acima estão marcados, seu plugin está funcionando em produção!

**Próximos passos:**
1. Integre com seu frontend React
2. Configure grupos de opções no admin
3. Teste com produtos reais

**Precisa de ajuda?**
Consulte a documentação completa em [INDEX.md](INDEX.md)

---

**Tempo total:** ~5-15 minutos  
**Dificuldade:** ⭐⭐☆☆☆ (Fácil)  
**Status:** ✅ Pronto para Produção
