# Cantinho dos Animais — loja online

Aplicação em PHP 8+ e MySQL para Apache/XAMPP. Inclui catálogo, busca e categorias, sacola, pedidos com confirmação pelo WhatsApp, contas de clientes e painel administrativo.

## Prévia publicada

[Ver o site demonstrativo](https://cantinho-dos-animais-site.vercel.app/) · [Repositório público no GitHub](https://github.com/NuelGama/cantinho-dos-animais-site)

A prévia reproduz a página inicial da loja, navegação, localização, avaliações, atendimento e pedido pelo WhatsApp. O catálogo real, preços, estoque, contas e pedidos ficam na aplicação PHP/MySQL local.

## Instalação local no XAMPP

1. Copie a pasta do projeto para `C:\xampp\htdocs\cantinho-dos-animais` e inicie Apache e MySQL no XAMPP.
2. Abra o phpMyAdmin, importe `database/install.sql` e aguarde a criação do banco `cantinho_animais` e das tabelas.
3. Copie `config/database.example.php` para `config/database.local.php` e informe ali os dados do MySQL local. Esse arquivo está no `.gitignore`.
4. Em `http://localhost/cantinho-dos-animais/admin/setup.php`, crie o primeiro acesso administrativo. Essa configuração inicial só aceita conexões de localhost e fecha depois de criar o administrador.
5. Entre no painel em `http://localhost/cantinho-dos-animais/admin/index.php`.

Ative as extensões `pdo_mysql`, `mbstring` e `fileinfo` do PHP. Se o limite padrão de upload do PHP estiver abaixo de 5 MB, ajuste `upload_max_filesize` para `6M` e `post_max_size` para `8M` no `php.ini` e reinicie o Apache. O usuário do MySQL precisa poder criar tabelas para a importação inicial e ler/gravar dados durante o uso. Para hospedar, use Apache/PHP 8+ com MySQL e HTTPS. Em hosts com variáveis de ambiente, configure `CANTINHO_DB_HOST`, `CANTINHO_DB_PORT`, `CANTINHO_DB_NAME`, `CANTINHO_DB_USER` e `CANTINHO_DB_PASSWORD` no painel do serviço; nunca faça commit das credenciais.

## Configuração e uso

- Cadastre categorias, produtos, preços, promoções e estoque pelo painel. O catálogo inicial não contém produtos, preços ou estoque fictícios.
- Cadastre banners e configure endereço, horário, canais e áreas de entrega em **Informações da loja**. Horário não confirmado aparece como consulta pelo WhatsApp.
- A entrega grátis é calculada para as áreas configuradas e pedidos a partir do mínimo definido. Abaixo desse valor, a taxa é exibida como pendente até a loja configurá-la ou confirmar o valor.
- O pedido fica pendente e não cobra pagamento online; cliente e loja combinam pagamento e entrega no WhatsApp.
- O primeiro administrador deve ser criado logo após importar o SQL. A rota de configuração inicial deixa de abrir depois disso.

## Segurança e dados

Senhas usam `password_hash`, operações de gravação exigem token CSRF e as consultas ao MySQL usam PDO com prepared statements. Os diretórios de configuração, includes e SQL são bloqueados para acesso direto no Apache. Imagens enviadas são validadas e limitadas a 5 MB. Faça backup periódico do banco e de `assets/uploads/`.

Fotos do banner e da página inicial carregam de URLs externas até serem substituídas por imagens próprias. A página do mapa e a busca de rotas dependem da conexão com a internet.

## O que vai ao Vercel

O projeto Vercel publica a página estática index.html, com catálogo demonstrativo e pedidos pelo WhatsApp. O .vercelignore mantém os arquivos PHP, SQL e de configuração fora do deployment. A aplicação PHP/MySQL requer um host compatível, banco persistente e configuração de armazenamento; ela ainda não está ativa no Vercel.
