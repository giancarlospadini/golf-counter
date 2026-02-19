# ⛳ Golf Counter - API e Documentazione

## 📋 Indice

1. [Panoramica](#panoramica)
2. [Database](#database)
3. [API REST](#api-rest)
4. [Pannello Amministrazione](#pannello-amministrazione)
5. [Installazione](#installazione)
6. [Esempi di Utilizzo](#esempi-di-utilizzo)

---

## 🎯 Panoramica

Golf Counter è un sistema completo per la gestione e ricerca di campi da golf a livello mondiale, con:

- **Database di 3400+ campi da golf** da molteplici paesi (Italia, Francia, Spagna, Regno Unito, Svizzera e altri)
- **API REST pubblica** per accedere ai dati
- **Pannello di amministrazione** per gestire i campi
- **Supporto per foto, recensioni e informazioni dettagliate**
- **Ricerca per nome, città, regione, paese e geolocalizzazione**

---

## 🗄️ Database

### Tabelle Principali

#### `golf_courses`
Tabella principale con i campi da golf:

```sql
- id (PK)
- external_id
- name
- country
- state (regione)
- city
- address
- latitude
- longitude
- phone
- website
- email
- photo_url
- logo_url
- description
- facilities (JSON)
- rating (0-5)
- green_fee_min
- green_fee_max
- opening_hours
- created_at
- updated_at
```

#### `course_holes`
Dettagli delle buche:

```sql
- id (PK)
- course_id (FK)
- hole_number
- par
- yards
- meters
- handicap_index
```

#### `course_photos`
Galleria fotografica:

```sql
- id (PK)
- course_id (FK)
- photo_url
- caption
- is_primary
- display_order
- created_at
```

#### `course_reviews`
Recensioni utenti:

```sql
- id (PK)
- course_id (FK)
- user_name
- rating (1-5)
- comment
- created_at
```

### Popolamento Database

```bash
# Popola database iniziale (22 campi)
https://www.waitless.it/golf/populate_database.php

# Aggiungi altri campi (20+ campi da altre regioni)
https://www.waitless.it/golf/add_more_courses.php

# Aggiorna schema database per foto e info extra
https://www.waitless.it/golf/upgrade_database.php
```

---

## 📡 API REST

Base URL: `https://www.waitless.it/golf/api/v1/`

### Endpoints

#### 1. **Cerca Campi da Golf**

**GET** `/courses`

Parametri:
- `q` - Ricerca testuale (nome, città, indirizzo)
- `country` - Filtra per paese (es. Italy, France, Spain, United Kingdom)
- `state` - Filtra per regione (es. Lazio, Toscana)
- `city` - Filtra per città
- `limit` - Numero massimo risultati (default: 50, max: 100)

Esempio:
```bash
GET /api/v1/courses.php?city=Roma&limit=10
```

Risposta:
```json
{
  "success": true,
  "status": 200,
  "message": "4 courses found",
  "data": {
    "courses": [
      {
        "id": 1,
        "name": "Circolo del Golf Roma Acquasanta",
        "city": "Roma",
        "state": "Lazio",
        "country": "Italy",
        "address": "Via Appia Nuova, 716/A, 00178 Roma",
        "latitude": 41.8458,
        "longitude": 12.5578,
        "phone": "+39 06 78 03 407",
        "website": "https://golfroma.it"
      }
    ],
    "count": 4,
    "search_params": {
      "city": "Roma",
      "limit": 10
    }
  }
}
```

#### 2. **Cerca per Geolocalizzazione**

**GET** `/courses?lat=...&lng=...`

Parametri:
- `lat` - Latitudine (richiesto)
- `lng` - Longitudine (richiesto)
- `radius` - Raggio in km (default: 50)
- `limit` - Numero massimo risultati

Esempio:
```bash
GET /api/v1/courses.php?lat=41.9028&lng=12.4964&radius=30
```

Risposta:
```json
{
  "success": true,
  "status": 200,
  "message": "5 courses found",
  "data": {
    "courses": [
      {
        "id": 1,
        "name": "Circolo del Golf Roma Acquasanta",
        "city": "Roma",
        "state": "Lazio",
        "country": "Italy",
        "address": "Via Appia Nuova, 716/A, 00178 Roma",
        "latitude": 41.8458,
        "longitude": 12.5578,
        "distance": 3.2
      }
    ],
    "count": 5,
    "search_params": {
      "latitude": 41.9028,
      "longitude": 12.4964,
      "radius_km": 30,
      "limit": 50
    }
  }
}
```

**Nota:** I parametri `lat` e `lng` devono essere passati come **query parameters** nell'URL, non come headers.

#### 3. **Dettagli Campo Specifico**

**GET** `/courses?id={id}`

Esempio:
```bash
GET /api/v1/courses.php?id=1
```

Risposta:
```json
{
  "success": true,
  "status": 200,
  "message": "Course retrieved successfully",
  "data": {
    "id": 1,
    "name": "Circolo del Golf Roma Acquasanta",
    "holes": [
      {
        "hole_number": 1,
        "par": 4,
        "yards": 385,
        "handicap": 5
      }
    ]
  }
}
```

#### 4. **Statistiche Database**

**GET** `/stats`

Esempio:
```bash
GET /api/v1/stats.php
```

Risposta:
```json
{
  "success": true,
  "data": {
    "total_courses": 3424,
    "total_holes": 810,
    "by_region": [
      {"state": "Essex", "count": 9},
      {"state": "Toscana", "count": 9},
      {"state": "France", "count": 8},
      {"state": "Normandie", "count": 7}
    ],
    "last_updated": "2026-02-16 12:00:00"
  }
}
```

### Codici di Risposta

- `200` - Success
- `400` - Bad Request
- `404` - Not Found
- `405` - Method Not Allowed
- `500` - Server Error

### CORS

L'API supporta CORS per permettere chiamate da qualsiasi dominio.

---

## 👨‍💼 Pannello Amministrazione

URL: `https://www.waitless.it/golf/admin/`

### Funzionalità

✅ **Dashboard con statistiche**
- Totale campi
- Distribuzione per regione
- Campi filtrati

✅ **Ricerca e Filtri**
- Ricerca per nome, città, indirizzo
- Filtro per regione
- Paginazione risultati

✅ **Gestione Campi**
- Aggiungi nuovo campo
- Modifica campo esistente
- Elimina campo
- Gestisci buche

✅ **Media Management**
- Upload foto campo
- Galleria immagini
- Logo campo

✅ **Recensioni**
- Visualizza recensioni
- Modera recensioni

---

## 🚀 Installazione

### Prerequisiti

- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx

### Step di Installazione

1. **Carica i file sul server**
```bash
# Upload via FTP nella directory: /golf/
```

2. **Configura il database**
```bash
# Modifica config/database.php con le tue credenziali
```

3. **Installa le tabelle**
```bash
# Visita: /golf/install_course_tables.php
```

4. **Popola il database**
```bash
# Visita: /golf/populate_database.php
# Opzionale: /golf/add_more_courses.php
```

5. **Aggiorna schema per media**
```bash
# Visita: /golf/upgrade_database.php
```

6. **Configura API key esterna (opzionale)**
```php
// In config/app.php
const GOLF_API_KEY = 'la-tua-api-key';
```

---

## 💡 Esempi di Utilizzo

### JavaScript/AJAX

```javascript
// Cerca campi a Roma
fetch('https://www.waitless.it/golf/api/v1/courses.php?city=Roma')
  .then(response => response.json())
  .then(data => {
    console.log(`Trovati ${data.data.count} campi`);
    data.data.courses.forEach(course => {
      console.log(course.name);
    });
  });

// Cerca campi vicini a me
navigator.geolocation.getCurrentPosition(position => {
  const lat = position.coords.latitude;
  const lng = position.coords.longitude;

  fetch(`https://www.waitless.it/golf/api/v1/courses.php?lat=${lat}&lng=${lng}&radius=50`)
    .then(response => response.json())
    .then(data => {
      console.log(`Campi nelle vicinanze: ${data.data.count}`);
    });
});
```

### PHP

```php
// Usa l'API nel tuo progetto PHP
$api_url = 'https://www.waitless.it/golf/api/v1/courses.php?state=Toscana';
$response = file_get_contents($api_url);
$data = json_decode($response, true);

foreach ($data['data']['courses'] as $course) {
    echo $course['name'] . "\n";
}
```

### Python

```python
import requests

# Cerca campi in Sicilia
response = requests.get('https://www.waitless.it/golf/api/v1/courses.php?state=Sicilia')
data = response.json()

print(f"Trovati {data['data']['count']} campi")
for course in data['data']['courses']:
    print(f"- {course['name']} ({course['city']})")
```

---

## 📊 Statistiche Attuali

- **3400+ campi da golf** a livello mondiale
- **170+ regioni** coperte
- **810+ buche** con dati dettagliati
- **Dati da fonti multiple**: verificati manualmente + OpenStreetMap

### Paesi Coperti

- Italia (campi con dati dettagliati e buche)
- Francia
- Spagna (150+ campi)
- Regno Unito (100+ campi)
- Svizzera (100+ campi)
- Altri paesi europei

**Nota:** L'import dei dati mondiali è in corso. Molti campi importati da OpenStreetMap potrebbero avere dati incompleti (regione, buche, contatti).

---

## 🔐 Sicurezza

- Parametri SQL con prepared statements
- Validazione input
- CORS configurabile
- Rate limiting (opzionale)

---

## 📝 Licenza

Uso libero per progetti personali e commerciali.

---

## 🤝 Contributi

Per aggiungere nuovi campi o segnalare errori, contatta l'amministratore.

---

## 📞 Supporto

Email: info@waitless.it
Website: https://www.waitless.it/golf/

---

**Ultimo aggiornamento**: 16 Febbraio 2026
