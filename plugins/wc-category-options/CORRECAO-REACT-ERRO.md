# 🔧 Correção de Erros React

## Erro 1: `fields.map is not a function`

### ❌ Problema

O erro acontece porque a API retorna um objeto com a estrutura:

```json
{
  "product_id": 123,
  "product_name": "Nome do Produto",
  "product_price": "99.90",
  "has_options": true,
  "options": [...]  // ← Array está aqui dentro
}
```

Mas o código está tentando fazer `.map()` diretamente no objeto inteiro.

### ✅ Solução

#### Opção 1: Corrigir no Hook

```typescript
// hooks/useProductOptions.ts
import { useState, useEffect } from 'react';
import { woocommerceOptionsAPI } from '../services/woocommerceOptionsAPI';

export const useProductOptions = (productId: number) => {
  const [options, setOptions] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [productInfo, setProductInfo] = useState<any>(null);

  useEffect(() => {
    let isMounted = true;

    const fetchOptions = async () => {
      if (!productId) {
        setLoading(false);
        return;
      }

      try {
        setLoading(true);
        setError(null);

        const data = await woocommerceOptionsAPI.getProductOptions(productId);

        if (isMounted) {
          // ✅ CORREÇÃO: Acessar data.options ao invés de data
          setOptions(data.options || []);
          setProductInfo({
            id: data.product_id,
            name: data.product_name,
            price: parseFloat(data.product_price) || 0,
          });
        }
      } catch (err: any) {
        if (isMounted) {
          setError(err.message);
          setOptions([]);
        }
      } finally {
        if (isMounted) {
          setLoading(false);
        }
      }
    };

    fetchOptions();

    return () => {
      isMounted = false;
    };
  }, [productId]);

  return { options, loading, error, productInfo };
};
```

#### Opção 2: Corrigir no Componente

```typescript
// ProductCustomOptions.tsx
import React, { useState, useEffect } from 'react';
import axios from 'axios';

interface ProductCustomOptionsProps {
  productId: number;
}

const ProductCustomOptions: React.FC<ProductCustomOptionsProps> = ({ productId }) => {
  const [fields, setFields] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const fetchOptions = async () => {
      try {
        setLoading(true);
        const response = await axios.get(
          `${process.env.REACT_APP_WP_URL}/wp-json/wcco/v1/options/${productId}`
        );

        // ✅ CORREÇÃO: Acessar response.data.options
        if (response.data && response.data.options) {
          setFields(response.data.options);
        } else {
          setFields([]);
        }
      } catch (err: any) {
        console.error('Erro ao buscar opções:', err);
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
    return <div>Carregando opções...</div>;
  }

  if (error) {
    return <div>Erro: {error}</div>;
  }

  if (!fields || fields.length === 0) {
    return null;
  }

  return (
    <div className="product-custom-options">
      {fields.map((field, index) => (
        <div key={index} className="option-field">
          <label>{field.title}</label>
          {/* Renderizar campo */}
        </div>
      ))}
    </div>
  );
};

export default ProductCustomOptions;
```

#### Opção 3: Adicionar Validação Defensiva

```typescript
// ProductCustomOptions.tsx (linha 78)

// ❌ ANTES (causava erro)
{fields.map((field, index) => (
  // ...
))}

// ✅ DEPOIS (com validação)
{Array.isArray(fields) && fields.map((field, index) => (
  // ...
))}

// OU ainda melhor:
{fields && Array.isArray(fields) && fields.length > 0 && fields.map((field, index) => (
  // ...
))}
```

---

## Erro 2: `<a> cannot be a descendant of <a>`

### ❌ Problema

Você tem um link `<a>` dentro de outro link `<a>`, o que é inválido em HTML:

```tsx
<a href="https://wa.me/351939076117">
  <div>
    <span>
      <a href="https://wa.me/351939076117"> {/* ❌ Link dentro de link */}
        WhatsApp
      </a>
    </span>
  </div>
</a>
```

### ✅ Solução

#### Opção 1: Remover o Link Interno

```tsx
// App.tsx (linha 559-568)

// ✅ CORRETO
<a 
  href="https://wa.me/351939076117"
  target="_blank"
  rel="noopener noreferrer"
  className="flex items-center gap-2 hover:text-[#25D366] transition-colors"
>
  <div>
    <span>WhatsApp</span> {/* ✅ Sem link interno */}
  </div>
</a>
```

#### Opção 2: Usar Apenas um Link

```tsx
// Se você precisa do ícone e texto clicáveis

<a 
  href="https://wa.me/351939076117"
  target="_blank"
  rel="noopener noreferrer"
  className="flex items-center gap-2 hover:text-[#25D366] transition-colors"
>
  <svg className="w-5 h-5">
    {/* Ícone do WhatsApp */}
  </svg>
  <span>+351 939 076 117</span>
</a>
```

#### Opção 3: Usar Div Clicável (se necessário)

```tsx
// Se você realmente precisa de estrutura complexa

<div 
  onClick={() => window.open('https://wa.me/351939076117', '_blank')}
  className="flex items-center gap-2 hover:text-[#25D366] transition-colors cursor-pointer"
>
  <svg className="w-5 h-5">
    {/* Ícone */}
  </svg>
  <span>+351 939 076 117</span>
</div>
```

---

## 🔍 Como Debugar

### 1. Verificar Resposta da API

```typescript
useEffect(() => {
  const fetchOptions = async () => {
    try {
      const response = await axios.get(`/wp-json/wcco/v1/options/${productId}`);
      
      // ✅ LOG para debug
      console.log('Resposta completa:', response.data);
      console.log('Tipo de options:', typeof response.data.options);
      console.log('É array?', Array.isArray(response.data.options));
      console.log('Conteúdo:', response.data.options);
      
      setFields(response.data.options || []);
    } catch (err) {
      console.error('Erro:', err);
    }
  };
  
  fetchOptions();
}, [productId]);
```

### 2. Adicionar Type Guards

```typescript
interface ProductOption {
  title: string;
  type: 'select' | 'radio' | 'image_swatch';
  required: boolean;
  options: Array<{
    label: string;
    price: string;
    image?: string;
  }>;
}

interface APIResponse {
  product_id: number;
  product_name: string;
  product_price: string;
  has_options: boolean;
  options: ProductOption[];
}

// Usar no componente
const [fields, setFields] = useState<ProductOption[]>([]);

useEffect(() => {
  const fetchOptions = async () => {
    try {
      const { data } = await axios.get<APIResponse>(
        `/wp-json/wcco/v1/options/${productId}`
      );
      
      // ✅ TypeScript vai garantir que data.options existe
      setFields(data.options);
    } catch (err) {
      console.error(err);
      setFields([]);
    }
  };
  
  fetchOptions();
}, [productId]);
```

---

## 📝 Código Completo Corrigido

### ProductCustomOptions.tsx

```typescript
import React, { useState, useEffect } from 'react';
import axios from 'axios';

interface OptionItem {
  label: string;
  price: string;
  image?: string;
}

interface ProductOption {
  title: string;
  type: 'select' | 'radio' | 'image_swatch';
  required: boolean;
  options: OptionItem[];
}

interface APIResponse {
  product_id: number;
  product_name: string;
  product_price: string;
  has_options: boolean;
  options: ProductOption[];
}

interface Props {
  productId: number;
  onOptionsChange?: (options: any) => void;
}

const ProductCustomOptions: React.FC<Props> = ({ productId, onOptionsChange }) => {
  const [fields, setFields] = useState<ProductOption[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [selectedOptions, setSelectedOptions] = useState<Record<number, any>>({});

  useEffect(() => {
    const fetchOptions = async () => {
      if (!productId) {
        setLoading(false);
        return;
      }

      try {
        setLoading(true);
        setError(null);

        const { data } = await axios.get<APIResponse>(
          `${process.env.REACT_APP_WP_URL}/wp-json/wcco/v1/options/${productId}`
        );

        console.log('API Response:', data);

        // ✅ CORREÇÃO: Acessar data.options
        if (data && Array.isArray(data.options)) {
          setFields(data.options);
        } else {
          setFields([]);
        }
      } catch (err: any) {
        console.error('Erro ao buscar opções:', err);
        setError(err.message || 'Erro ao carregar opções');
        setFields([]);
      } finally {
        setLoading(false);
      }
    };

    fetchOptions();
  }, [productId]);

  useEffect(() => {
    if (onOptionsChange) {
      onOptionsChange(selectedOptions);
    }
  }, [selectedOptions, onOptionsChange]);

  const handleOptionChange = (fieldIndex: number, option: OptionItem) => {
    setSelectedOptions(prev => ({
      ...prev,
      [fieldIndex]: option
    }));
  };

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
        ⚠️ {error}
      </div>
    );
  }

  // ✅ VALIDAÇÃO: Verificar se fields é array e não está vazio
  if (!Array.isArray(fields) || fields.length === 0) {
    return null;
  }

  return (
    <div className="product-custom-options space-y-4">
      <h3 className="text-lg font-semibold">Personalize seu Produto</h3>

      {/* ✅ CORREÇÃO: Validação antes do map */}
      {fields.map((field, fieldIndex) => (
        <div key={fieldIndex} className="option-field">
          <label className="block text-sm font-medium mb-2">
            {field.title}
            {field.required && <span className="text-red-500 ml-1">*</span>}
          </label>

          {field.type === 'select' && (
            <select
              className="w-full border rounded px-3 py-2"
              required={field.required}
              onChange={(e) => {
                const option = field.options.find(opt => opt.label === e.target.value);
                if (option) handleOptionChange(fieldIndex, option);
              }}
            >
              <option value="">Escolha uma opção</option>
              {field.options.map((opt, i) => (
                <option key={i} value={opt.label}>
                  {opt.label}
                  {parseFloat(opt.price) > 0 && ` (+R$ ${parseFloat(opt.price).toFixed(2)})`}
                </option>
              ))}
            </select>
          )}

          {field.type === 'radio' && (
            <div className="space-y-2">
              {field.options.map((opt, i) => (
                <label key={i} className="flex items-center space-x-2 cursor-pointer">
                  <input
                    type="radio"
                    name={`option_${fieldIndex}`}
                    value={opt.label}
                    required={field.required}
                    onChange={() => handleOptionChange(fieldIndex, opt)}
                    className="form-radio"
                  />
                  <span>
                    {opt.label}
                    {parseFloat(opt.price) > 0 && (
                      <span className="text-green-600 ml-1">
                        +R$ {parseFloat(opt.price).toFixed(2)}
                      </span>
                    )}
                  </span>
                </label>
              ))}
            </div>
          )}

          {field.type === 'image_swatch' && (
            <div className="grid grid-cols-4 gap-2">
              {field.options.map((opt, i) => (
                <label
                  key={i}
                  className={`cursor-pointer border-2 rounded overflow-hidden ${
                    selectedOptions[fieldIndex]?.label === opt.label
                      ? 'border-blue-500'
                      : 'border-gray-200'
                  }`}
                >
                  <input
                    type="radio"
                    name={`option_${fieldIndex}`}
                    value={opt.label}
                    required={field.required}
                    onChange={() => handleOptionChange(fieldIndex, opt)}
                    className="sr-only"
                  />
                  {opt.image ? (
                    <img src={opt.image} alt={opt.label} className="w-full h-20 object-cover" />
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

---

## ✅ Checklist de Correção

- [ ] Acessar `data.options` ao invés de `data` diretamente
- [ ] Adicionar validação `Array.isArray(fields)` antes do `.map()`
- [ ] Adicionar tipos TypeScript para melhor validação
- [ ] Remover links `<a>` aninhados no Footer
- [ ] Adicionar logs de debug para verificar resposta da API
- [ ] Testar com produto que tem opções
- [ ] Testar com produto sem opções
- [ ] Verificar console do navegador para erros

---

## 🧪 Como Testar

1. Abra o console do navegador (F12)
2. Vá para a página do produto
3. Verifique os logs:
   - "API Response:" deve mostrar o objeto completo
   - "options" deve ser um array
4. Se ainda houver erro, copie a resposta da API e me envie

---

## 📞 Precisa de Ajuda?

Se o erro persistir, me envie:
1. O código completo do componente ProductCustomOptions.tsx
2. A resposta da API (console.log)
3. A mensagem de erro completa
