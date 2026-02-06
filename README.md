# C2 Command & Control Platform

<div align="center">

![C2 Platform](https://img.shields.io/badge/C2-Platform-purple?style=for-the-badge)
![Version](https://img.shields.io/badge/version-2.0.0-blue?style=for-the-badge)
![Laravel](https://img.shields.io/badge/Laravel-12.x-red?style=for-the-badge&logo=laravel)
![Vue](https://img.shields.io/badge/Vue-3.x-green?style=for-the-badge&logo=vue.js)
![License](https://img.shields.io/badge/license-MIT-green?style=for-the-badge)

**Professional Command & Control for Modern Infrastructure**

[Features](#-features) • [Quick Start](#-quick-start) • [Documentation](#-documentation) • [Demo](#-demo)

</div>

---

## 🌟 Overview

C2 Platform is a professional, enterprise-grade Command & Control system designed for managing remote agents with real-time monitoring and command execution. Built with modern web technologies, it provides a unified dashboard for complete infrastructure control.

### Why C2 Platform?

- **Real-Time Monitoring** - Live agent status updates without page refreshes
- **Unified Dashboard** - Single-page interface for all operations
- **Professional UI** - Enterprise-ready design with smooth animations
- **Multi-Language** - Full support for English and Spanish
- **Cross-Platform** - Works on Windows, Linux, and macOS
- **Secure** - Built with security best practices

---

## ✨ Features

### 🎯 Core Capabilities

- **Real-Time Agent Management**
  - Live status monitoring (Active, Offline, Lost)
  - Automatic status updates every 5 seconds
  - Search and filter agents instantly
  - Quick stats dashboard

- **Remote Command Execution**
  - Professional terminal interface
  - Real-time command output
  - Command history tracking
  - Queue-based execution

- **Unified Dashboard**
  - Three-panel layout for efficiency
  - Agent list with live search
  - Integrated terminal
  - System metrics and activity feed

- **Multi-Language Support**
  - English and Spanish translations
  - Language switcher in UI
  - Persistent language selection
  - Easy to add more languages

### 🎨 Professional UI/UX

- Modern, clean design with professional aesthetics
- Smooth animations and transitions
- Responsive layout for all screen sizes
- Dark-themed terminal interface
- Live status indicators with pulse animations
- Corporate landing page

### 🔒 Security & Reliability

- Secure agent-server communications
- Status-based agent monitoring
- Automatic reconnection handling
- Error logging and tracking
- 99.9% uptime target

---

## 🚀 Quick Start

### Prerequisites

- **PHP** >= 8.2
- **Composer**
- **Node.js** >= 18.x
- **npm** or **yarn**
- **MySQL** or **PostgreSQL**
- **Python** >= 3.7 (for agents)

### Installation

#### 1. Clone the Repository

```bash
git clone <repository-url>
cd cmd-ctl
```

#### 2. Backend Setup

```bash
cd backend

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Configure environment
cp .env.example .env
php artisan key:generate

# Configure database in .env
# DB_CONNECTION=mysql
# DB_DATABASE=cmd_ctl
# DB_USERNAME=root
# DB_PASSWORD=

# Run migrations
php artisan migrate

# Build frontend assets
npm run build
# or for development with hot reload
npm run dev

# Start the server
php artisan serve
```

#### 3. Agent Setup

```bash
cd agent

# Install Python dependencies
pip install -r requirements.txt

# Configure agent (optional)
cp .env.example .env
# Edit .env with your settings

# Run the agent
python c2_agent.py
# or with custom server
python c2_agent.py http://your-server:8000
```

### Access the Platform

- **Landing Page**: `http://localhost:8000`
- **Dashboard**: `http://localhost:8000/dashboard`

---

## 📖 Documentation

### Using the Unified Dashboard

The dashboard provides a three-panel interface for complete control:

#### Left Panel - Agent List

- Browse all connected agents
- Search by hostname, IP, or platform
- View quick stats (Active, Offline, Lost)
- Click any agent to select it

#### Center Panel - Terminal & Details

- View selected agent information
- Execute commands in real-time
- See command output instantly
- Access command history

#### Right Panel - System Overview

- Monitor total agents
- View recent activity feed
- Track system metrics

### Executing Commands

1. Select an agent from the left panel
2. Type your command in the terminal input
3. Press **Enter** or click **Execute**
4. View real-time output in the terminal
5. Command is queued and executed on next agent heartbeat

### Agent Configuration

Create a `.env` file in the `agent/` directory:

```env
# Server Configuration
C2_SERVER_URL=http://127.0.0.1:8000
C2_AGENT_UUID=

# Timing (in seconds)
C2_HEARTBEAT_INTERVAL=10
C2_COMMAND_TIMEOUT=30

# Language (en or es)
C2_LANGUAGE=en

# Logging
C2_LOG_LEVEL=INFO
```

### Frontend Configuration

Customize the platform in `resources/js/config/`:

- **theme.js** - Colors, typography, spacing, shadows
- **constants.js** - Timeouts, intervals, API endpoints

---

## 🎨 Customization

### Adding New Languages

1. Create translation file: `resources/js/i18n/locales/{locale}.json`
2. Add backend translations: `lang/{locale}/app.php`
3. Update supported languages in `constants.js`
4. Add to language switcher component

### Theming

Edit `resources/js/config/theme.js` to customize:

- Color palette
- Typography (fonts, sizes, weights)
- Spacing system
- Border radius
- Shadows and transitions
- Breakpoints

---

## 🏗️ Architecture

### Technology Stack

- **Backend**: Laravel 12.x (PHP 8.2+)
- **Frontend**: Vue 3 + Inertia.js
- **Styling**: Tailwind CSS + Custom CSS
- **Database**: MySQL / PostgreSQL
- **Agent**: Python 3.7+
- **Real-Time**: Auto-polling (5s intervals)

### Project Structure

```
cmd-ctl/
├── agent/                    # Python agent
│   ├── config.py            # Agent configuration
│   ├── c2_agent.py          # Main agent script
│   └── .env.example         # Configuration template
│
└── backend/                 # Laravel backend
    ├── app/
    │   ├── Http/Controllers/
    │   └── Models/
    ├── resources/
    │   ├── css/
    │   │   ├── landing.css      # Landing page styles
    │   │   ├── dashboard.css    # Dashboard styles
    │   │   └── professional.css # Base theme
    │   └── js/
    │       ├── Pages/
    │       │   ├── Welcome.vue      # Corporate landing
    │       │   └── Dashboard/
    │       │       └── Unified.vue  # Main dashboard
    │       ├── Components/
    │       │   ├── LanguageSwitcher.vue
    │       │   └── UI/
    │       ├── composables/
    │       │   ├── useRealtime.js   # Real-time updates
    │       │   └── useToast.js      # Notifications
    │       ├── config/
    │       │   ├── theme.js         # Theme config
    │       │   └── constants.js     # App constants
    │       └── i18n/
    │           └── locales/
    │               ├── en.json
    │               └── es.json
    └── routes/
        ├── api.php
        └── web.php
```

---

## 🔧 Development

### Running in Development Mode

```bash
# Terminal 1 - Frontend (with hot reload)
npm run dev

# Terminal 2 - Backend
php artisan serve
```

### Building for Production

```bash
npm run build
```

### Code Style

- **PHP**: PSR-12 coding standard
- **JavaScript**: ESLint with Vue 3 recommended rules
- **CSS**: BEM methodology with utility classes

---

## 📊 API Documentation

### Agent Endpoints

| Method | Endpoint                                     | Description           |
| ------ | -------------------------------------------- | --------------------- |
| POST   | `/api/c2/agents/register`                    | Register new agent    |
| POST   | `/api/c2/agents/{uuid}/heartbeat`            | Send heartbeat        |
| GET    | `/api/c2/agents/{uuid}/commands`             | Get pending commands  |
| POST   | `/api/c2/agents/{uuid}/commands/{id}/result` | Submit command result |

### Dashboard Endpoints

| Method | Endpoint                   | Description           |
| ------ | -------------------------- | --------------------- |
| GET    | `/api/c2/agents`           | List all agents       |
| POST   | `/api/c2/agents/create`    | Create agent manually |
| POST   | `/api/c2/commands/execute` | Execute command       |
| GET    | `/api/c2/commands/recent`  | Get recent commands   |

---

## 🎯 Roadmap

### Current Version (2.0.0)

- ✅ Corporate landing page
- ✅ Unified real-time dashboard
- ✅ Multi-language support (EN/ES)
- ✅ Professional UI/UX
- ✅ Real-time polling updates

### Planned Features

- [ ] WebSocket support for instant updates
- [ ] Command autocomplete
- [ ] Terminal command history (up/down arrows)
- [ ] Bulk command execution
- [ ] Agent grouping and tagging
- [ ] Advanced filtering and search
- [ ] Export reports (PDF, CSV)
- [ ] Dark mode toggle
- [ ] Keyboard shortcuts (Ctrl+K, etc.)
- [ ] Role-based access control (RBAC)
- [ ] Audit logging
- [ ] Performance metrics dashboard

---

## ⚠️ Security Notice

> **Important**: This platform is designed for authorized infrastructure management only.
>
> - Commands execute with agent privileges
> - Use only in controlled environments
> - Do not expose to the internet without proper security
> - Implement authentication and authorization for production
> - Regular security audits recommended

---

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

---

## 🙏 Acknowledgments

- Built with [Laravel](https://laravel.com/)
- Frontend powered by [Vue 3](https://vuejs.org/) and [Inertia.js](https://inertiajs.com/)
- Styled with [Tailwind CSS](https://tailwindcss.com/)
- Icons from [Heroicons](https://heroicons.com/)
- Fonts from [Google Fonts](https://fonts.google.com/) (Inter, Fira Code)

---

## 📧 Support

For support, questions, or feature requests:

- Open an issue in the repository
- Check the documentation
- Review the walkthrough guide

---

<div align="center">

**Made with ❤️ for professional infrastructure management**

[⬆ Back to Top](#c2-command--control-platform)

</div>
