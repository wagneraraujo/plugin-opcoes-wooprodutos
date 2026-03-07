# 🔌 Exemplos de Integração React

## Configuração Inicial

### 1. Variáveis de Ambiente

Crie um arquivo `.env` no seu projeto React:

```env
REACT_APP_WP_URL=https://seusite.com
REACT_APP_API_TIMEOUT=10000
```

### 2. Serviço de API

Crie `src/services/woocommerceOptionsAPI.js`:

```javascript
import axios from 'axios';

const API_BASE = `${process.env.REACT_APP_WP_URL}/wp-json/wcco/v1`;
const TIMEOUT = parseInt(process.env.REACT_APP_API_TIMEOUT) || 10000;

// Criar instância do axios com configurações padrão
const apiClient = axios.create({
  baseURL: API_BASE,
  timeout: TIMEOUT,
  headers: {
    'Content-Type': 'application/json',
  },
});

// Interceptor para logging (opcional)
apiClient.interceptors.request.use(
  (config) => {
    console.log(`[API Request] ${config.method.toUpperCase()} ${config.url}`);
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Interceptor para tratamento de erros
apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response) {
      // Erro com resposta do servidor
      console.error('[API Error]', error.response.status, error.response.data);
    } else if (error.request) {
      // Erro sem resposta (timeout, network)
      console.error('[API Error] Sem resposta do servidor');
    } else {
      // Erro na configuração da requisição
      console.error('[API Error]', error.message);
    }
    return Promise.reject(error);
  }
);

export const woocommerceOptionsAPI = {
  /**
   * Verifica se a API está funcionando
   * @returns {Promise<boolean>}
   */
  checkHealth: async () => {
    try {
      const { data } = await apiClient.get('/health');
      return data.status === 'ok';
    } catch (error) {
      console.error('Health check falhou:', error);
      return false;
    }
  },

  /**
   * Obtém opções customizadas de um produto
   * @param {number} productId - ID do produto WooCommerce
   * @returns {Promise<Object>}
   */
  getProductOptions: async (productId) => {
    try {
      const { data } = await apiClient.get(`/options/${productId}`);
      return data;
    } catch (error) {
      if (error.response?.status === 404) {
        throw new Error('Produto não encontrado');
      }
      throw new Error('Erro ao buscar opções do produto');
    }
  },

  /**
   * Lista todos os grupos de opções (útil para debug)
   * @returns {Promise<Array>}
   */
  getGroups: async () => {
    try {
      const { data } = await apiClient.get('/groups');
      return data;
    } catch (error) {
      console.error('Erro ao listar grupos:', error);
      return [];
    }
  },
};

export default woocommerceOptionsAPI;
```

---

## Componentes React

### 1. Hook Customizado para Opções do Produto

Crie `src/hooks/useProductOptions.js`:

```javascript
import { useState, useEffect } from 'react';
import { woocommerceOptionsAPI } from '../services/woocommerceOptionsAPI';

export const useProductOptions = (productId) => {
  const [options, setOptions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [productInfo, setProductInfo] = useState(null);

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
          setOptions(data.options || []);
          setProductInfo({
            id: data.product_id,
            name: data.product_name,
            price: parseFloat(data.product_price) || 0,
          });
        }
      } catch (err) {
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

### 2. Componente de Opções do Produto

Crie `src/components/ProductOptions/ProductOptions.jsx`:

```javascript
import React, { useState, useEffect } from 'react';
import { useProductOptions } from '../../hooks/useProductOptions';
import './ProductOptions.css';

const ProductOptions = ({ productId, onOptionsChange, onPriceChange }) => {
  const { options, loading, error, productInfo } = useProductOptions(productId);
  const [selectedOptions, setSelectedOptions] = useState({});
  const [totalPrice, setTotalPrice] = useState(0);

  // Calcular preço total quando opções mudarem
  useEffect(() => {
    if (!productInfo) return;

    let additionalPrice = 0;
    Object.values(selectedOptions).forEach((option) => {
      additionalPrice += parseFloat(option.price) || 0;
    });

    const total = productInfo.price + additionalPrice;
    setTotalPrice(total);

    if (onPriceChange) {
      onPriceChange(total);
    }
  }, [selectedOptions, productInfo, onPriceChange]);

  // Notificar mudanças nas opções
  useEffect(() => {
    if (onOptionsChange) {
      onOptionsChange(selectedOptions);
    }
  }, [selectedOptions, onOptionsChange]);

  const handleOptionChange = (fieldIndex, fieldTitle, optionLabel, optionPrice) => {
    setSelectedOptions((prev) => ({
      ...prev,
      [fieldIndex]: {
        title: fieldTitle,
        label: optionLabel,
        price: optionPrice,
      },
    }));
  };

  if (loading) {
    return (
      <div className="product-options-loading">
        <div className="spinner"></div>
        <p>Carregando opções...</p>
      </div>
    );
  }

  if (error) {
    return (
      <div className="product-options-error">
        <p>⚠️ {error}</p>
      </div>
    );
  }

  if (!options || options.length === 0) {
    return null;
  }

  return (
    <div className="product-options">
      <h3 className="product-options-title">Personalize seu Produto</h3>

      {options.map((field, fieldIndex) => (
        <div key={fieldIndex} className={`option-field option-type-${field.type}`}>
          <label className="option-label">
            {field.title}
            {field.required && <span className="required">*</span>}
          </label>

          {field.type === 'select' && (
            <select
              className="option-select"
              required={field.required}
              onChange={(e) => {
                const selectedOption = field.options.find(
                  (opt) => opt.label === e.target.value
                );
                if (selectedOption) {
                  handleOptionChange(
                    fieldIndex,
                    field.title,
                    selectedOption.label,
                    selectedOption.price
                  );
                }
              }}
            >
              <option value="">Escolha uma opção</option>
              {field.options.map((opt, optIndex) => (
                <option key={optIndex} value={opt.label}>
                  {opt.label}
                  {opt.price > 0 && ` (+R$ ${parseFloat(opt.price).toFixed(2)})`}
                </option>
              ))}
            </select>
          )}

          {field.type === 'radio' && (
            <div className="option-radio-group">
              {field.options.map((opt, optIndex) => (
                <label key={optIndex} className="option-radio-label">
                  <input
                    type="radio"
                    name={`option_${fieldIndex}`}
                    value={opt.label}
                    required={field.required}
                    onChange={() =>
                      handleOptionChange(fieldIndex, field.title, opt.label, opt.price)
                    }
                  />
                  <span className="radio-text">
                    {opt.label}
                    {opt.price > 0 && (
                      <span className="price-addon">
                        {' '}
                        +R$ {parseFloat(opt.price).toFixed(2)}
                      </span>
                    )}
                  </span>
                </label>
              ))}
            </div>
          )}

          {field.type === 'image_swatch' && (
            <div className="option-swatch-group">
              {field.options.map((opt, optIndex) => (
                <label
                  key={optIndex}
                  className={`option-swatch ${
                    selectedOptions[fieldIndex]?.label === opt.label ? 'selected' : ''
                  }`}
                  title={opt.label}
                >
                  <input
                    type="radio"
                    name={`option_${fieldIndex}`}
                    value={opt.label}
                    required={field.required}
                    onChange={() =>
                      handleOptionChange(fieldIndex, field.title, opt.label, opt.price)
                    }
                  />
                  {opt.image ? (
                    <img src={opt.image} alt={opt.label} className="swatch-image" />
                  ) : (
                    <span className="swatch-text">{opt.label}</span>
                  )}
                  {opt.price > 0 && (
                    <span className="swatch-price">+R$ {parseFloat(opt.price).toFixed(2)}</span>
                  )}
                </label>
              ))}
            </div>
          )}
        </div>
      ))}

      {totalPrice > 0 && (
        <div className="product-options-total">
          <strong>Preço Total:</strong>
          <span className="total-price">R$ {totalPrice.toFixed(2)}</span>
        </div>
      )}
    </div>
  );
};

export default ProductOptions;
```

### 3. CSS para o Componente

Crie `src/components/ProductOptions/ProductOptions.css`:

```css
.product-options {
  margin: 20px 0;
  padding: 20px;
  background: #f9f9f9;
  border-radius: 8px;
}

.product-options-title {
  margin-bottom: 20px;
  font-size: 1.2em;
  color: #333;
}

.option-field {
  margin-bottom: 20px;
}

.option-label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #333;
}

.required {
  color: #e74c3c;
  margin-left: 4px;
}

.option-select {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 14px;
}

.option-radio-group {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.option-radio-label {
  display: flex;
  align-items: center;
  cursor: pointer;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  transition: all 0.3s;
}

.option-radio-label:hover {
  background: #fff;
  border-color: #0073aa;
}

.option-radio-label input[type='radio'] {
  margin-right: 10px;
}

.price-addon {
  color: #27ae60;
  font-weight: 600;
}

.option-swatch-group {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.option-swatch {
  position: relative;
  cursor: pointer;
  border: 2px solid #ddd;
  border-radius: 4px;
  overflow: hidden;
  transition: all 0.3s;
}

.option-swatch:hover {
  border-color: #0073aa;
  transform: scale(1.05);
}

.option-swatch.selected {
  border-color: #0073aa;
  box-shadow: 0 0 0 2px rgba(0, 115, 170, 0.2);
}

.option-swatch input[type='radio'] {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.swatch-image {
  width: 80px;
  height: 80px;
  object-fit: cover;
  display: block;
}

.swatch-text {
  display: block;
  padding: 10px 15px;
  font-size: 14px;
}

.swatch-price {
  position: absolute;
  bottom: 0;
  right: 0;
  background: rgba(0, 0, 0, 0.7);
  color: white;
  padding: 2px 6px;
  font-size: 11px;
  border-radius: 4px 0 0 0;
}

.product-options-total {
  margin-top: 20px;
  padding: 15px;
  background: white;
  border-radius: 4px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 1.1em;
}

.total-price {
  color: #27ae60;
  font-weight: bold;
  font-size: 1.3em;
}

.product-options-loading,
.product-options-error {
  padding: 20px;
  text-align: center;
}

.spinner {
  border: 3px solid #f3f3f3;
  border-top: 3px solid #0073aa;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  animation: spin 1s linear infinite;
  margin: 0 auto 10px;
}

@keyframes spin {
  0% {
    transform: rotate(0deg);
  }
  100% {
    transform: rotate(360deg);
  }
}

.product-options-error {
  color: #e74c3c;
  background: #fee;
  border-radius: 4px;
}
```

---

## Uso nos Componentes

### Exemplo 1: Página de Produto Simples

```javascript
import React from 'react';
import ProductOptions from './components/ProductOptions/ProductOptions';

function ProductPage({ productId }) {
  const handleOptionsChange = (selectedOptions) => {
    console.log('Opções selecionadas:', selectedOptions);
  };

  const handlePriceChange = (totalPrice) => {
    console.log('Preço total:', totalPrice);
  };

  return (
    <div className="product-page">
      <h1>Detalhes do Produto</h1>

      <ProductOptions
        productId={productId}
        onOptionsChange={handleOptionsChange}
        onPriceChange={handlePriceChange}
      />

      <button className="add-to-cart">Adicionar ao Carrinho</button>
    </div>
  );
}

export default ProductPage;
```

### Exemplo 2: Com Context API

```javascript
// contexts/CartContext.js
import React, { createContext, useContext, useState } from 'react';

const CartContext = createContext();

export const CartProvider = ({ children }) => {
  const [cart, setCart] = useState([]);

  const addToCart = (product, options) => {
    setCart((prev) => [
      ...prev,
      {
        ...product,
        customOptions: options,
        id: Date.now(), // ID único para o item
      },
    ]);
  };

  return (
    <CartContext.Provider value={{ cart, addToCart }}>
      {children}
    </CartContext.Provider>
  );
};

export const useCart = () => useContext(CartContext);

// ProductPage.js
import React, { useState } from 'react';
import ProductOptions from './components/ProductOptions/ProductOptions';
import { useCart } from './contexts/CartContext';

function ProductPage({ product }) {
  const [selectedOptions, setSelectedOptions] = useState({});
  const [totalPrice, setTotalPrice] = useState(product.price);
  const { addToCart } = useCart();

  const handleAddToCart = () => {
    addToCart(
      {
        ...product,
        finalPrice: totalPrice,
      },
      selectedOptions
    );

    alert('Produto adicionado ao carrinho!');
  };

  return (
    <div className="product-page">
      <h1>{product.name}</h1>
      <p>Preço base: R$ {product.price}</p>

      <ProductOptions
        productId={product.id}
        onOptionsChange={setSelectedOptions}
        onPriceChange={setTotalPrice}
      />

      <button onClick={handleAddToCart} className="add-to-cart">
        Adicionar ao Carrinho - R$ {totalPrice.toFixed(2)}
      </button>
    </div>
  );
}

export default ProductPage;
```

---

## Testes

### Teste Unitário com Jest

```javascript
// ProductOptions.test.js
import { render, screen, waitFor } from '@testing-library/react';
import ProductOptions from './ProductOptions';
import { woocommerceOptionsAPI } from '../../services/woocommerceOptionsAPI';

jest.mock('../../services/woocommerceOptionsAPI');

describe('ProductOptions', () => {
  it('deve mostrar loading inicialmente', () => {
    woocommerceOptionsAPI.getProductOptions.mockImplementation(
      () => new Promise(() => {})
    );

    render(<ProductOptions productId={123} />);
    expect(screen.getByText(/carregando/i)).toBeInTheDocument();
  });

  it('deve renderizar opções quando carregadas', async () => {
    woocommerceOptionsAPI.getProductOptions.mockResolvedValue({
      product_id: 123,
      product_name: 'Produto Teste',
      product_price: '99.90',
      has_options: true,
      options: [
        {
          title: 'Tamanho',
          type: 'select',
          required: true,
          options: [
            { label: 'P', price: '0' },
            { label: 'M', price: '10' },
          ],
        },
      ],
    });

    render(<ProductOptions productId={123} />);

    await waitFor(() => {
      expect(screen.getByText('Tamanho')).toBeInTheDocument();
    });
  });

  it('deve mostrar erro quando API falhar', async () => {
    woocommerceOptionsAPI.getProductOptions.mockRejectedValue(
      new Error('Produto não encontrado')
    );

    render(<ProductOptions productId={999} />);

    await waitFor(() => {
      expect(screen.getByText(/produto não encontrado/i)).toBeInTheDocument();
    });
  });
});
```

---

## Dicas de Performance

### 1. Memoização

```javascript
import React, { useMemo } from 'react';

const ProductOptions = ({ productId, onOptionsChange }) => {
  const { options, loading, error } = useProductOptions(productId);

  const memoizedOptions = useMemo(() => {
    return options.map((field, index) => ({
      ...field,
      id: `field_${index}`,
    }));
  }, [options]);

  // Resto do componente...
};
```

### 2. Debounce para Mudanças

```javascript
import { useCallback } from 'react';
import debounce from 'lodash/debounce';

const debouncedPriceChange = useCallback(
  debounce((price) => {
    if (onPriceChange) {
      onPriceChange(price);
    }
  }, 300),
  [onPriceChange]
);
```

---

## Conclusão

Com esses exemplos, você tem uma base sólida para integrar as opções customizadas do WooCommerce no seu frontend React. Adapte conforme necessário para seu caso de uso específico!
