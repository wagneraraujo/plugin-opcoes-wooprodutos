# 🔧 Correção Específica - ProductCustomOptions.tsx

## 📊 Diagnóstico

Baseado nos logs do console:

```javascript
✅ Opções WCCO recebidas: {
  product_id: 14,
  product_name: 'Teste produto',
  product_price: '200',
  options: Array(3),  // ← Array está aqui
  has_options: true
}
```

**Erro na linha 78:**
```
ProductCustomOptions.tsx:78 Uncaught TypeError: fields.map is not a function
```

## ❌ Código Atual (ERRADO)

Você provavelmente tem algo assim:

```typescript
// ProductCustomOptions.tsx

const [fields, setFields] = useState([]);

useEffect(() => {
  const fetchOptions = async () => {
    const data = await fetchProductOptions(productId);
    setFields(data); // ❌ ERRADO: data é um objeto, não array
  };
  fetchOptions();
}, [productId]);

// Linha 78
return (
  <div>
    {fields.map((field, index) => (  // ❌ ERRO: fields não é array
      <div key={index}>{field.title}</div>
    ))}
  </div>
);
```

## ✅ Código Corrigido

### Opção 1: Corrigir no setState

```typescript
// ProductCustomOptions.tsx

const [fields, setFields] = useState([]);

useEffect(() => {
  const fetchOptions = async () => {
    const data = await fetchProductOptions(productId);
    
    // ✅ CORREÇÃO: Acessar data.options
    if (data && data.options && Array.isArray(data.options)) {
      setFields(data.options);
    } else {
      setFields([]);
    }
  };
  fetchOptions();
}, [productId]);

// Linha 78 - Agora funciona!
return (
  <div>
    {fields.map((field, index) => (
      <div key={index}>{field.title}</div>
    ))}
  </div>
);
```

### Opção 2: Adicionar Validação no Render

```typescript
// ProductCustomOptions.tsx

const [fields, setFields] = useState([]);

useEffect(() => {
  const fetchOptions = async () => {
    const data = await fetchProductOptions(productId);
    setFields(data.options || []); // ✅ Acessa data.options
  };
  fetchOptions();
}, [productId]);

// Linha 78 - Com validação extra
return (
  <div>
    {Array.isArray(fields) && fields.map((field, index) => (
      <div key={index}>{field.title}</div>
    ))}
  </div>
);
```

### Opção 3: Código Completo Corrigido

```typescript
// ProductCustomOptions.tsx
import React, { useState, useEffect } from 'react';

interface ProductCustomOptionsProps {
  productId: number;
  onOptionsChange?: (options: any) => void;
}

const ProductCustomOptions: React.FC<ProductCustomOptionsProps> = ({ 
  productId, 
  onOptionsChange 
}) => {
  const [fields, setFields] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const fetchOptions = async () => {
      try {
        setLoading(true);
        setError(null);

        // Sua função que busca da API
        const data = await fetchProductOptions(productId);
        
        console.log('📦 Dados recebidos:', data);
        console.log('📋 Options:', data.options);
        console.log('🔍 É array?', Array.isArray(data.options));

        // ✅ CORREÇÃO PRINCIPAL: Acessar data.options
        if (data && data.options && Array.isArray(data.options)) {
          setFields(data.options);
        } else {
          console.warn('⚠️ Nenhuma opção encontrada ou formato inválido');
          setFields([]);
        }
      } catch (err: any) {
        console.error('❌ Erro ao buscar opções:', err);
        setError(err.message);
        setFields([]);
      } finally {
        setLoading(false);
      }
    };

    if (productId) {
      fetchOptions();
    }
  }, [productId]);

  if (loading) {
    return (
      <div className="flex items-center justify-center p-4">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
        <span className="ml-2">Carregando opções...</span>
      </div>
    );
  }

  if (error) {
    return (
      <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
        ⚠️ Erro: {error}
      </div>
    );
  }

  // ✅ Validação antes do render
  if (!fields || !Array.isArray(fields) || fields.length === 0) {
    return null; // Ou <div>Nenhuma opção disponível</div>
  }

  // ✅ LINHA 78 CORRIGIDA - Agora fields é um array válido
  return (
    <div className="product-custom-options space-y-4">
      <h3 className="text-lg font-semibold mb-4">Personalize seu Produto</h3>

      {fields.map((field, index) => (
        <div key={index} className="option-field mb-4">
          <label className="block text-sm font-medium mb-2">
            {field.title}
            {field.required && <span className="text-red-500 ml-1">*</span>}
          </label>

          {/* SELECT */}
          {field.type === 'select' && (
            <select 
              className="w-full border rounded px-3 py-2"
              required={field.required}
            >
              <option value="">Escolha uma opção</option>
              {field.options?.map((opt: any, i: number) => (
                <option key={i} value={opt.label}>
                  {opt.label}
                  {parseFloat(opt.price) > 0 && ` (+€${opt.price})`}
                </option>
              ))}
            </select>
          )}

          {/* RADIO */}
          {field.type === 'radio' && (
            <div className="space-y-2">
              {field.options?.map((opt: any, i: number) => (
                <label key={i} className="flex items-center space-x-2">
                  <input
                    type="radio"
                    name={`option_${index}`}
                    value={opt.label}
                    required={field.required}
                  />
                  <span>
                    {opt.label}
                    {parseFloat(opt.price) > 0 && (
                      <span className="text-green-600 ml-1">
                        +€{opt.price}
                      </span>
                    )}
                  </span>
                </label>
              ))}
            </div>
          )}

          {/* IMAGE SWATCH */}
          {field.type === 'image_swatch' && (
            <div className="grid grid-cols-4 gap-2">
              {field.options?.map((opt: any, i: number) => (
                <label
                  key={i}
                  className="cursor-pointer border-2 rounded overflow-hidden hover:border-blue-500"
                >
                  <input
                    type="radio"
                    name={`option_${index}`}
                    value={opt.label}
                    required={field.required}
                    className="sr-only"
                  />
                  {opt.image ? (
                    <img 
                      src={opt.image} 
                      alt={opt.label} 
                      className="w-full h-20 object-cover" 
                    />
                  ) : (
                    <div className="w-full h-20 flex items-center justify-center bg-gray-100">
                      {opt.label}
                    </div>
                  )}
                </label>
              ))}
            </div>
          )}
        </div>
      ))}
    </div>
  );
};

export default ProductCustomOptions;
```

## 🔍 Se Estiver Usando wordpress.ts

Baseado nos seus logs, você tem um arquivo `wordpress.ts` que faz a requisição. Certifique-se de que ele retorna os dados corretamente:

```typescript
// wordpress.ts (linha ~412-431)

export const fetchProductOptions = async (productId: number) => {
  console.log('🔍 Buscando opções de categoria WCCO para produto:', productId);
  
  const url = `https://loja.local/wp-json/wcco/v1/options/${productId}`;
  console.log('  Tentando:', url);

  try {
    const response = await fetch(url);
    console.log('  Status:', response.status);

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const data = await response.json();
    console.log('✅ Opções WCCO recebidas:', data);

    // ✅ IMPORTANTE: Retornar o objeto completo
    // O componente vai acessar data.options
    return data;

  } catch (error) {
    console.error('❌ Erro ao buscar opções WCCO:', error);
    throw error;
  }
};
```

## 📝 Checklist de Correção

### 1. Localize o arquivo ProductCustomOptions.tsx
```bash
# No seu projeto React
find . -name "ProductCustomOptions.tsx"
```

### 2. Encontre a linha 78
Procure por algo como:
```typescript
{fields.map((field, index) => (
```

### 3. Verifique o useEffect acima
Procure onde `setFields` é chamado:
```typescript
setFields(data); // ❌ ERRADO
```

### 4. Corrija para:
```typescript
setFields(data.options || []); // ✅ CORRETO
```

### 5. Adicione validação no render
```typescript
{Array.isArray(fields) && fields.map((field, index) => (
```

## 🧪 Como Testar

1. Salve as alterações
2. Recarregue a página
3. Abra o console (F12)
4. Verifique os logs:

```
✅ Deve aparecer:
📦 Dados recebidos: {product_id: 14, options: Array(3), ...}
📋 Options: [Array com 3 itens]
🔍 É array? true
```

5. O componente deve renderizar sem erros

## 🎯 Resumo da Correção

**Antes:**
```typescript
setFields(data); // data é objeto
fields.map(...) // ❌ ERRO: objeto não tem .map()
```

**Depois:**
```typescript
setFields(data.options); // data.options é array
fields.map(...) // ✅ OK: array tem .map()
```

## 📞 Ainda com Erro?

Se o erro persistir, me envie:

1. O código completo do arquivo `ProductCustomOptions.tsx`
2. O código da função que busca os dados (provavelmente em `wordpress.ts`)
3. O log completo do console mostrando a estrutura de `data`

Posso então fazer uma correção mais específica para o seu código.
