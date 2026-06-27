# AI Customer Support Agent

PHP-based AI support agent with **LLM tool-calling**, database lookups, and **Telegram human escalation**.

Built for e-commerce / SaaS support workflows — the agent can query user accounts, check deposits, wallet balance, and escalate complex tickets to a live support team.

![PHP](https://img.shields.io/badge/PHP-8+-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?style=flat&logo=mysql&logoColor=white)
![OpenRouter](https://img.shields.io/badge/LLM-OpenRouter-7C3AED?style=flat)
![License](https://img.shields.io/badge/License-MIT-green?style=flat)

## Features

- **AI chat UI** — Modern responsive interface with session-based conversations
- **Function calling** — Agent calls tools: `lookup_user`, `check_deposits`, `check_wallet`, `escalate_to_human`
- **OpenRouter integration** — Works with any compatible LLM (Gemma, Llama, etc.)
- **Telegram escalation** — Auto-forward unresolved tickets to support group
- **Embeddable widget** — `widget.js` for integration into existing websites
- **Graceful fallback** — Retries without tools if model doesn't support function calling

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8+, PDO/MySQL |
| AI | OpenRouter API, tool-calling loop |
| Frontend | Vanilla JavaScript, CSS |
| Notifications | Telegram Bot API |

## Project Structure

```
├── api.php              # Chat API endpoint
├── index.php            # Main chat UI
├── widget.js            # Embeddable support widget
├── config.example.php   # Configuration template
├── lib/
│   ├── AiAgent.php      # LLM agent with tool loop
│   ├── SupportTools.php # Database tool definitions
│   ├── Database.php     # PDO connection
│   └── TelegramEscalation.php
└── assets/
    ├── app.js
    └── style.css
```

## Quick Start

### 1. Clone & configure

```bash
git clone https://github.com/omjishingh/ai-support-agent.git
cd ai-support-agent
cp config.example.php config.php
```

Edit `config.php` with your OpenRouter API key, database credentials, and Telegram bot settings.

### 2. Run locally

```bash
php -S localhost:8080
```

Open [http://localhost:8080](http://localhost:8080)

Or on Windows:

```bat
start.bat
```

### 3. API usage

```bash
curl -X POST http://localhost:8080/api.php \
  -H "Content-Type: application/json" \
  -d '{"messages":[{"role":"user","content":"Check my deposit status"}]}'
```

## Configuration

| Key | Description |
|-----|-------------|
| `openrouter_api_key` | Your [OpenRouter](https://openrouter.ai) API key |
| `model` | LLM model ID (e.g. `google/gemma-3-27b-it:free`) |
| `db` | MySQL connection for user/order lookups |
| `telegram` | Bot token + support group ID for escalation |

## Screenshots

> Add screenshots of your chat UI here after deployment.

## License

MIT License — free to use and modify.
