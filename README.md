# Avaliação de TCC — Desenvolvimento de Sistemas

Site em PHP, SQLite e Bootstrap 5 para a banca avaliar a documentação e a apresentação dos TCCs.

## Acessos

| Usuário     | Senha    | O que faz                                |
|-------------|----------|------------------------------------------|
| `admin`     | `123456` | Vê as médias e a classificação           |
| `lucio`     | `123456` | Avalia os grupos de 1 a 8                |
| `igor`      | `123456` | Avalia os grupos de 1 a 8                |
| `guilherme` | `123456` | Avalia os grupos de 1 a 8                |

Os avaliadores veem somente as próprias notas. As médias aparecem apenas para o `admin`.

## Como rodar no computador

Requer PHP 8.1 ou mais recente com a extensão `pdo_sqlite` (já vem no XAMPP).
Na pasta do projeto:

```powershell
php -S 0.0.0.0:8000 -t public
```

Depois abra <http://localhost:8000>.

### Acessar pelo celular

1. Deixe o computador e os celulares na mesma rede Wi-Fi.
2. Descubra o IP do computador com `ipconfig` (linha "Endereço IPv4").
3. No celular, abra `http://IP-DO-COMPUTADOR:8000`.
4. Se o Windows perguntar, permita o acesso do PHP em redes privadas.

As telas carregam o Bootstrap pela internet (CDN), então os aparelhos precisam de conexão.

### Usando o Apache do XAMPP

Copie a pasta do projeto para `C:\xampp\htdocs\`, inicie o Apache e abra
<http://localhost/avaliacao-tcc/>.

## Hospedagem

O site precisa de um servidor com PHP. O GitHub Pages **não** executa PHP.
Em uma hospedagem pública, use HTTPS, troque a senha padrão (principalmente a do `admin`)
e confirme que as pastas `app/` e `dados/` não abrem pelo navegador.

## Avaliação

- 6 perguntas de documentação e 6 de apresentação, com notas inteiras de 0 a 10.
- O avaliador pode abrir um grupo já avaliado e alterar as notas.
- Média do avaliador: média das 12 notas que ele deu ao grupo.
- Média do grupo: média dos avaliadores que já enviaram notas.

Para mudar o texto das perguntas, edite [`app/perguntas.php`](app/perguntas.php).

## Banco de dados

É criado sozinho no primeiro acesso, em `dados/avaliacoes.sqlite`. A pasta `dados/` precisa
ter permissão de escrita. Para zerar tudo (apaga as notas), pare o servidor e exclua esse arquivo.
