# Golf Counter Web App

Una web app PHP/MySQL per tracciare i punteggi nelle partite di golf, con database di 3400+ campi da golf mondiali e API REST pubblica.

## Caratteristiche

- **Creazione partite**: Partite da 9 o 18 buche
- **QR Code**: Condivisione facile tramite QR code
- **Iscrizione giocatori**: I giocatori si uniscono scansionando il QR
- **Sistema di rotazione**: Ogni giocatore segna i punti del successivo
- **Punteggi per buca**: Tracciamento dettagliato buca per buca
- **Classifica in tempo reale**: Aggiornamenti automatici
- **Responsive**: Ottimizzato per dispositivi mobili
- **Database campi**: 3400+ campi da golf da Italia, Francia, Spagna, UK, Svizzera e altri
- **API REST**: API pubblica per ricerca campi per nome, posizione e geolocalizzazione

## Struttura File

```
golf-counter/
├── index.php              # Pagina principale
├── create_game.php         # Creazione nuove partite
├── game.php               # Vista partita con QR code
├── join.php               # Iscrizione giocatori
├── scorecard.php          # Inserimento punteggi
├── summary.php            # Classifica completa
├── config/
│   └── database.php       # Configurazione database
├── models/
│   ├── Game.php           # Model partite
│   ├── Player.php         # Model giocatori
│   └── Score.php          # Model punteggi
├── api/
│   ├── update_score.php   # API aggiornamento punteggi
│   ├── complete_hole.php  # API completamento buca
│   └── v1/               # API REST pubblica (courses, stats)
├── services/
│   ├── GolfCourseAPI.php  # Client API esterna
│   └── FallbackGolfData.php # Dati di fallback
└── database/
    └── schema.sql         # Schema database
```

## Installazione

1. **Database**: Importa `database/schema.sql` in MySQL
2. **Configurazione**: Modifica `config/database.php` con le tue credenziali
3. **Upload**: Carica tutti i file nella cartella `/golf/` del tuo dominio
4. **URL Base**: Aggiorna gli URL in `game.php` se necessario

## Configurazione Database

Modifica `config/database.php`:

```php
private $host = 'localhost';
private $db_name = 'golf_counter';
private $username = 'your_username';
private $password = 'your_password';
```

## Come Funziona

1. **Crea partita**: Un giocatore crea una nuova partita
2. **Condividi**: Mostra il QR code agli altri giocatori
3. **Iscrizione**: I giocatori scansionano e si iscrivono
4. **Rotazione**: Sistema automatico di rotazione per il punteggio
5. **Tracciamento**: Ogni giocatore segna i colpi del giocatore successivo
6. **Classifica**: Visualizzazione in tempo reale dei risultati

## Requisiti

- PHP 7.4+
- MySQL 5.7+
- Supporto PDO
- Web server (Apache/Nginx)

## Note

- L'app è ottimizzata per l'uso su smartphone
- Aggiornamenti automatici ogni 5-10 secondi
- Sistema di sessioni per identificare i giocatori
- QR code generati tramite API esterna (qrserver.com)