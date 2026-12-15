# Bruno requests

Open this folder as a collection in Bruno. Choose the `local` environment.

1. Start Laravel from the project folder with `php artisan serve --host=127.0.0.1 --port=8000`.
2. In the admin panel, open **API-токены**, create a token, and paste its one-time value into `apiToken` in `environments/local.bru`.
3. Run **Poll stats** to view the response counts and question statistics. **Stats without token** and **Unknown poll** demonstrate the 401 and 404 cases.
4. **Open public poll** loads the sample poll form. Update `shortCode` to use another active public link.

The API endpoint available in this project is `GET /api/v1/polls/{id}/stats`. Poll answers are submitted through the public HTML form, not through a JSON API endpoint.
