"""
Configuration module for C2 Agent
Centralized configuration management
"""

import os
from typing import Optional


class AgentConfig:
    """Centralized agent configuration"""
    
    # Server Configuration
    SERVER_URL: str = os.getenv('C2_SERVER_URL', 'http://127.0.0.1:8000')
    AGENT_UUID: Optional[str] = os.getenv('C2_AGENT_UUID', None)
    
    # Timing Configuration
    HEARTBEAT_INTERVAL: int = int(os.getenv('C2_HEARTBEAT_INTERVAL', '10'))
    COMMAND_TIMEOUT: int = int(os.getenv('C2_COMMAND_TIMEOUT', '30'))
    
    # Language Configuration
    LANGUAGE: str = os.getenv('C2_LANGUAGE', 'en')
    
    # Logging Configuration
    LOG_LEVEL: str = os.getenv('C2_LOG_LEVEL', 'INFO')
    LOG_FILE: Optional[str] = os.getenv('C2_LOG_FILE', None)
    
    # Retry Configuration
    MAX_RETRIES: int = int(os.getenv('C2_MAX_RETRIES', '3'))
    RETRY_DELAY: int = int(os.getenv('C2_RETRY_DELAY', '5'))
    
    @classmethod
    def load_from_file(cls, filepath: str = '.env'):
        """Load configuration from .env file"""
        if os.path.exists(filepath):
            with open(filepath, 'r') as f:
                for line in f:
                    line = line.strip()
                    if line and not line.startswith('#') and '=' in line:
                        key, value = line.split('=', 1)
                        os.environ[key.strip()] = value.strip()
    
    @classmethod
    def validate(cls) -> bool:
        """Validate configuration"""
        if not cls.SERVER_URL:
            raise ValueError("SERVER_URL is required")
        
        if cls.HEARTBEAT_INTERVAL < 1:
            raise ValueError("HEARTBEAT_INTERVAL must be at least 1 second")
        
        if cls.COMMAND_TIMEOUT < 1:
            raise ValueError("COMMAND_TIMEOUT must be at least 1 second")
        
        if cls.LANGUAGE not in ['en', 'es']:
            raise ValueError("LANGUAGE must be 'en' or 'es'")
        
        return True


# Language translations
TRANSLATIONS = {
    'en': {
        'banner': 'C2 Agent - Professional Command & Control',
        'server': 'Server',
        'starting': 'Starting agent...',
        'registered': 'Agent registered successfully',
        'uuid': 'UUID',
        'hostname': 'Hostname',
        'platform': 'Platform',
        'active': 'Agent is now active. Press Ctrl+C to stop.',
        'received_commands': 'Received {count} pending command(s)',
        'executing': 'Executing: {command}',
        'executed': 'Command executed',
        'failed': 'Command failed',
        'result_submitted': 'Result submitted for command {id}',
        'registration_failed': 'Registration failed',
        'heartbeat_failed': 'Heartbeat failed',
        'stopped': 'Agent stopped by user',
        'error': 'Error',
    },
    'es': {
        'banner': 'Agente C2 - Comando y Control Profesional',
        'server': 'Servidor',
        'starting': 'Iniciando agente...',
        'registered': 'Agente registrado exitosamente',
        'uuid': 'UUID',
        'hostname': 'Nombre del Host',
        'platform': 'Plataforma',
        'active': 'El agente está activo. Presiona Ctrl+C para detener.',
        'received_commands': 'Recibidos {count} comando(s) pendiente(s)',
        'executing': 'Ejecutando: {command}',
        'executed': 'Comando ejecutado',
        'failed': 'Comando fallido',
        'result_submitted': 'Resultado enviado para comando {id}',
        'registration_failed': 'Registro fallido',
        'heartbeat_failed': 'Latido fallido',
        'stopped': 'Agente detenido por el usuario',
        'error': 'Error',
    }
}


def get_translation(key: str, lang: str = None, **kwargs) -> str:
    """Get translated string"""
    if lang is None:
        lang = AgentConfig.LANGUAGE
    
    translation = TRANSLATIONS.get(lang, TRANSLATIONS['en']).get(key, key)
    
    if kwargs:
        return translation.format(**kwargs)
    
    return translation


def t(key: str, **kwargs) -> str:
    """Shorthand for get_translation"""
    return get_translation(key, **kwargs)
