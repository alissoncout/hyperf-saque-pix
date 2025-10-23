# 💰 SAQUE PIX

Este projeto é uma API para gerenciamento de saques e agendamentos, desenvolvida como parte de um teste técnico.

### 🚀 Para iniciar o projeto, execute:

   ```bash
   docker compose up -d
   ```

O comando acima irá:

✅ Instalar todas as dependências

✅ Executar as migrations do banco de dados

✅ Popular o banco com dados de teste via seeder

✅ Iniciar todos os serviços necessários

> 🔎 Observação: O seeder gera **UUIDs aleatórios** para as contas.  
> Para testar os endpoints, consulte a tabela `accounts` e copie o `ID` da conta desejada.

### 🔗 Acesso aos Serviços

📧 MailHog (Interface de Email)
URL: http://localhost:8025/


🗄️ MySQL (Banco de Dados)
URL: http://localhost:3307/

> Usuário: tecnofit
> Senha: secret

## 📌 Funcionalidades e Detalhes da Implementação

### 🌱 Seeds

Foi criado um comando específico para popular contas:

```bash
php bin/hyperf.php seed:accounts
```

### ⏱️ Processamento de Agendamentos
O processamento dos saques agendados é realizado pelo comando:

```bash
php bin/hyperf.php withdraws:process-scheduled
```
É chamado via cron a cada minuto.

### 🔎 Health Check
Uma rota simples para verificar o estado da aplicação:

```http
GET /health
```

### 💸 Rota de Saque
Conforme solicitado no escopo do teste:

```http
POST /{accountId}/balance/withdraw
```

### ✅ Fluxo de Validação do Saque

1️⃣ **Controller**
- Validação inicial dos dados enviados na requisição

2️⃣ **Service**
- Verifica se a conta existe
- Confere se há saldo suficiente
- Valida o tipo de chave informado
- Checa o tipo de agendamento para definir se é:
  - Saque imediato ✅
  - Saque agendado 📅

### 📌 Resultado da Operação

- ✅ Se todas validações forem aprovadas:
  - Saque é **efetuado imediatamente** ou **agendado**, conforme regra
- ✉️ Independente do sucesso ou falha:
  - Um **e-mail é enviado ao usuário** informando o status da tentativa de saque

### 📝 Logs
Realizei alguns logs diretamente no Service para oferecer uma observabilidade básica do fluxo de execução e possíveis erros.

### 🧱 Arquitetura / Observação Técnica
A lógica de manipulação do banco de dados foi desenvolvida diretamente no Service.

Embora funcional, uma abstração utilizando Repository Pattern é recomendada para futuras melhorias de arquitetura (clean code e separação de responsabilidades).