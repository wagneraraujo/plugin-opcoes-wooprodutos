#!/bin/bash

# Script de teste para endpoints da API WooCommerce Category Options
# Uso: ./test-endpoints.sh https://seusite.com 123

# Cores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Verificar argumentos
if [ -z "$1" ]; then
    echo -e "${RED}Erro: URL do site não fornecida${NC}"
    echo "Uso: $0 <URL_DO_SITE> [PRODUCT_ID]"
    echo "Exemplo: $0 https://seusite.com 123"
    exit 1
fi

SITE_URL=$1
PRODUCT_ID=${2:-123}
API_BASE="${SITE_URL}/wp-json/wcco/v1"

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Teste de API - WC Category Options${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""
echo -e "Site: ${YELLOW}${SITE_URL}${NC}"
echo -e "API Base: ${YELLOW}${API_BASE}${NC}"
echo ""

# Função para testar endpoint
test_endpoint() {
    local name=$1
    local endpoint=$2
    local expected_status=${3:-200}
    
    echo -e "${BLUE}Testando:${NC} ${name}"
    echo -e "Endpoint: ${endpoint}"
    
    # Fazer requisição e capturar status code e resposta
    response=$(curl -s -w "\n%{http_code}" "${endpoint}")
    http_code=$(echo "$response" | tail -n1)
    body=$(echo "$response" | sed '$d')
    
    # Verificar status code
    if [ "$http_code" -eq "$expected_status" ]; then
        echo -e "${GREEN}✓ Status: ${http_code}${NC}"
    else
        echo -e "${RED}✗ Status: ${http_code} (esperado: ${expected_status})${NC}"
    fi
    
    # Mostrar resposta formatada (se for JSON)
    if command -v jq &> /dev/null; then
        echo -e "${YELLOW}Resposta:${NC}"
        echo "$body" | jq '.' 2>/dev/null || echo "$body"
    else
        echo -e "${YELLOW}Resposta:${NC}"
        echo "$body"
    fi
    
    echo ""
    echo "---"
    echo ""
}

# Teste 1: Health Check
test_endpoint "Health Check" "${API_BASE}/health" 200

# Teste 2: Listar Grupos
test_endpoint "Listar Grupos de Opções" "${API_BASE}/groups" 200

# Teste 3: Opções do Produto
test_endpoint "Opções do Produto (ID: ${PRODUCT_ID})" "${API_BASE}/options/${PRODUCT_ID}" 200

# Teste 4: Produto Inexistente (deve retornar 404)
test_endpoint "Produto Inexistente (deve falhar)" "${API_BASE}/options/999999" 404

# Teste 5: Verificar Headers CORS
echo -e "${BLUE}Testando:${NC} Headers CORS"
echo -e "Endpoint: ${API_BASE}/health"
echo ""

headers=$(curl -s -I "${API_BASE}/health")

if echo "$headers" | grep -qi "Access-Control-Allow-Origin"; then
    echo -e "${GREEN}✓ Header CORS encontrado${NC}"
    echo "$headers" | grep -i "Access-Control"
else
    echo -e "${RED}✗ Header CORS não encontrado${NC}"
    echo -e "${YELLOW}Headers recebidos:${NC}"
    echo "$headers"
fi

echo ""
echo "---"
echo ""

# Resumo
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Resumo dos Testes${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""
echo -e "Site testado: ${YELLOW}${SITE_URL}${NC}"
echo -e "Produto testado: ${YELLOW}${PRODUCT_ID}${NC}"
echo ""
echo -e "${GREEN}Testes concluídos!${NC}"
echo ""
echo "Próximos passos:"
echo "1. Verifique se todos os endpoints retornaram status 200"
echo "2. Verifique se os headers CORS estão presentes"
echo "3. Se houver erros, consulte o README-PRODUCAO.md"
echo ""
