# Elasticsearch

В качестве датасета взят [its5Q/habr_qna](https://huggingface.co/datasets/its5Q/habr_qna) (723 430 вопросов, 1 213 901 ответ, 2 454 826 комментариев, 1 818 тегов) и преобразован в таблицы MySQL скриптом `database/seeders/QuestionsSeeder.php` (из `data/questions.jsonl`).

## Разворот проекта

1. Скопировать `.env` поднять контейнеры:

```bash
cp .env.example .env
docker compose up -d --build
```

2. Собрать фронтенд:

```bash
npm install
npm run build
```

3. Скачать файл `questions.jsonl` из датасета [its5Q/habr_qna](https://huggingface.co/datasets/its5Q/habr_qna) и положить его в директорию `data/questions.jsonl`.

4. Выполнить миграции и загрузить датасет из `data/questions.jsonl`:

```bash
docker compose exec php-fpm php artisan migrate
docker compose exec php-fpm php artisan db:seed
```

5. Выполнить индексацию:

```bash
docker compose exec php-fpm php artisan elasticsearch:index-questions
```


## Команды

- **Полная переиндексация**
  ```bash
  docker compose exec php-fpm php artisan elasticsearch:index-questions
  ```
- **Проверка состояния интеграции и синхронизации с MySQL:**
  ```bash
  docker compose exec php-fpm php artisan elasticsearch:health
  ```
  Показывает статус кластера, задержку ответа, активный индекс за алиасом `questions`, число вопросов в MySQL и ES и разницу (`Sync diff`).

- **Замер производительности**
  ```bash
  docker compose exec php-fpm php artisan search:benchmark
  ```

## API

Для проверки синхронизации данных добавлено api для добавления/изменения/удаления записей

- **`POST /api/questions`** — создаёт случайный вопрос через фабрику и ставит задачу индексации (`IndexQuestionJob`) в очередь. Возвращает `201 Created`.
  ```bash
  curl -X POST http://localhost:8080/api/questions
  ```

- **`PUT` / `PATCH /api/questions/{id}`** — обновляет поля вопроса и ставит задачу переиндексации (`IndexQuestionJob`) в очередь. Возвращает `200 OK`.  
  Доступные поля (все опциональны): `title` (string, до 255), `description` (string), `author` (string, до 255), `complexity` (`Простой`, `Средний`, `Сложный`, `Оценить`), `tags` (массив строк до 100 символов).
  ```bash
  curl -X PATCH http://localhost:8080/api/questions/1 \
    -H "Content-Type: application/json" \
    -d '{"title": "Новый заголовок", "complexity": "Средний", "tags": ["php", "laravel"]}'
  ```

- **`DELETE /api/questions/{id}`** — удаляет вопрос из MySQL и ставит задачу удаления из индекса (`DeleteQuestionJob`) в очередь. Возвращает `204 No Content`.
  ```bash
  curl -X DELETE http://localhost:8080/api/questions/1
  ```

## Результаты бенчмарка
Объём данных: **723 430 вопросов**, **1 213 901 ответ**, **1 818 тегов**.  
Команда: `docker compose exec php-fpm php artisan search:benchmark`

| Сценарий | MySQL (мс) | MySQL найдено | ES (мс) | ES найдено |
| --- | ---: | ---: | ---: | ---: |
| Full-text: `"laravel"` | 5 643.80 | 8 226 | 44.02 | 8 112 |
| Full-text + filters (`php`, `Средний`) | 12 104.22 | 79 | 34.86 | 78 |
| Full-text + answers: `"docker"` | 25 281.90 | 4 653 | 26.20 | 4 456 |
| Fuzzy (опечатка): `"elastisearch"` | 12 398.75 | 2 | 34.22 | 601 |
| Filters: `javascript`, `2020-2022`, `accepted` | 3 264.40 | 14 540 | 18.17 | 14 540 |
| Nested filter: `answer_author "alex"` | 8 242.22 | 24 153 | 28.06 | 24 153 |

## API
