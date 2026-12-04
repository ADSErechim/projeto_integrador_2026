# Projeto Integrador 3 (PI3)

Ambiente de desenvolvimento orquestrado com Docker Compose, composto por API Laravel (PHP 8.5), Frontend em Next.js e Banco de Dados MySQL 8.0.

---

## 📁 Estrutura do Projeto

```text
├── backend/
│   └── PI3-API/        # Sub-repositório da API (Laravel)
├── frontend/
│   └── PI3-Frontend/   # Sub-repositório da interface (Next.js)
├── docker/
│   ├── nginx/          # Configurações do Nginx (webserver)
│   ├── php/            # Dockerfile do PHP-FPM
│   └── node/           # Dockerfile do Node.js
├── docker-compose.yml  # Orquestração dos containers
└── .gitignore

```

---

## 🚀 Passo a Passo para Execução

**1. Clonar os repositórios:**

```bash
git clone git@github.com:ADS-PI3-2026/PI3-API.git backend/PI3-API
git clone git@github.com:ADS-PI3-2026/PI3-Front.git frontend/PI3-Frontend

```

**2. Ajustar permissões no WSL:**

```bash
sudo chown -R $USER:$USER .

```

**3. Configurar as variáveis do Backend (`backend/PI3-API/.env`):**
Crie ou edite o arquivo `.env` dentro da pasta `backend/PI3-API` com as credenciais do container:

```env
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=PI_3
DB_USERNAME=root
DB_PASSWORD=root

SESSION_DRIVER=file
CACHE_STORE=file

```

**4. Subir os containers:**

```bash
docker compose up -d --build

```

**5. Finalizar a configuração da API:**

```bash
# Ajusta permissões das pastas de escrita do Laravel
docker compose exec backend chmod -R 777 storage bootstrap/cache

# Gera a chave do Laravel e executa as migrations
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate

```

---

## 🌐 Endereços de Acesso

| Serviço | URL / Porta | Descrição |
| --- | --- | --- |
| **Frontend** | `http://localhost:3000` | Interface Next.js |
| **Backend API** | `http://localhost:8000` | API Laravel via Nginx |
| **MySQL** | `localhost:3306` | Base `PI_3` (`root` / `root`) |

---

## 🛠️ Comandos Úteis

* **Acompanhar logs:** `docker compose logs -f`
* **Rodar migrations:** `docker compose exec backend php artisan migrate`
* **Limpar cache da API:** `docker compose exec backend php artisan config:clear`
* **Parar a aplicação:** `docker compose down`
