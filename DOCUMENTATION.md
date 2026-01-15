# Documentação da Aplicação

Este documento descreve as rotas e funcionalidades da aplicação.

## Visão Geral

A aplicação é construída com Laravel e utiliza os seguintes componentes principais:

-   **Livewire/Volt**: Para componentes de front-end interativos.
-   **WorkOS**: Para autenticação de usuários.
-   **MQTT**: Para comunicação em tempo real com dispositivos IoT, operando em segundo plano.

## Rotas de Autenticação

A autenticação é gerenciada através do WorkOS.

-   `GET /login`
    -   **Nome da Rota**: `login`
    -   **Funcionalidade**: Redireciona usuários não autenticados para a página de login do WorkOS. Acessível apenas para visitantes.

-   `GET /authenticate`
    -   **Funcionalidade**: Rota de callback após a autenticação no WorkOS. O sistema autentica o usuário na aplicação e o redireciona para o dashboard. Acessível apenas para visitantes.

-   `POST /logout`
    -   **Nome da Rota**: `logout`
    -   **Funcionalidade**: Desconecta o usuário autenticado da aplicação, utilizando o sistema de logout do WorkOS.

## Rotas da Aplicação

Estas são as rotas principais que os usuários interagem após a autenticação. Todas as rotas deste grupo requerem que o usuário esteja autenticado.

-   `GET /`
    -   **Funcionalidade**: Exibe a página de boas-vindas da aplicação.

-   `GET /dashboard`
    -   **Nome da Rota**: `dashboard`
    -   **Funcionalidade**: Exibe o painel principal da aplicação para usuários autenticados.

-   `GET /settings`
    -   **Funcionalidade**: Redireciona o usuário para a página de configurações de perfil em `/settings/profile`.

-   `GET /settings/profile`
    -   **Nome da Rota**: `settings.profile`
    -   **Funcionalidade**: Exibe a página de configurações de perfil do usuário, renderizada através do componente Livewire Volt `settings.profile`.

-   `GET /settings/appearance`
    -   **Nome da Rota**: `settings.appearance`
    -   **Funcionalidade**: Exibe a página de configurações de aparência, renderizada através do componente Livewire Volt `settings.appearance`.

## Funcionalidades de Fundo (Backend)

A aplicação possui um robusto sistema de backend para gerenciar alertas e comunicação com dispositivos IoT via protocolo MQTT. Essas funcionalidades não são expostas diretamente através de rotas HTTP, mas operam através de comandos de console e jobs em fila.

### Componentes MQTT

-   **Comandos Artisan**:
    -   `mqtt:consume`: Inicia um worker para escutar e processar mensagens de tópicos MQTT.
    -   `mqtt:dispatch-message`: Um comando para despachar mensagens MQTT para testes ou tarefas administrativas.

-   **Jobs em Fila**:
    -   `ConsumeMqttMessage`: Job que processa uma mensagem MQTT individual recebida.
    -   `PublishMqttMessage`: Job para publicar uma mensagem em um tópico MQTT.

-   **Eventos**:
    -   `EmergencyTriggered`: Disparado quando um alerta de emergência é recebido.
    -   `EmergencyResolved`: Disparado quando uma situação de emergência é resolvida.

### Modelos de Dados Relevantes

-   `Device`: Representa um dispositivo IoT físico registrado no sistema.
-   `Alert`: Registra um evento de alerta, provavelmente associado a um dispositivo.
-   `User`: O modelo de usuário padrão do Laravel.
