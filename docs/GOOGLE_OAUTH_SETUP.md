# Google OAuth setup for Attendance Tracker

The current frontend uses Google Identity Services through `@react-oauth/google` and sends the returned ID-token credential to the Laravel API. The backend verifies that token with the Google Web Client ID.

## 1. Check whether the original Google Cloud project is accessible

1. Open [Google Cloud Console](https://console.cloud.google.com/).
2. Sign in with the Google account you used when the project was developed.
3. Open the project selector and look for the old Attendance Tracker project.
4. Open **APIs & Services → Credentials** and look for an OAuth 2.0 Client ID whose application type is **Web application**.

If the old project is unavailable, you can create a new Google Cloud project and a new OAuth Web Client ID. The application does not depend on retaining the original project.

## 2. Create or configure the Web Client ID

1. Select the correct Google Cloud project.
2. Open **Google Auth Platform** or **APIs & Services → OAuth consent screen**, depending on the console layout.
3. Configure the app name, support email, audience, and required contact information.
4. If the app is in External testing mode, add the Google accounts that need to test sign-in.
5. Open **APIs & Services → Credentials**.
6. Create an OAuth client ID with application type **Web application**.
7. Add these authorized JavaScript origins for local development:
   - `http://localhost:5173`
   - `http://127.0.0.1:5173` (only if you use this origin)
8. Add the deployed frontend origin when a production domain is selected.

The current Google Identity Services credential flow uses the authorized JavaScript origin and the Web Client ID. A redirect URI is not used by the current sign-in implementation.

## 3. Configure both applications

Use the **same Web Client ID** in both environment files.

Frontend: `frontend/.env`

```dotenv
VITE_API_BASE_URL=http://127.0.0.1:8000
VITE_GOOGLE_CLIENT_ID=your-web-client-id.apps.googleusercontent.com
```

Backend: `api-backend/.env`

```dotenv
GOOGLE_CLIENT_ID=your-web-client-id.apps.googleusercontent.com
```

The current backend ID-token verification does not require a Google client secret. Do not put a client secret in the frontend or commit it to Git.

Restart the Vite development server after changing frontend environment variables, and restart the Laravel server after changing backend environment variables.

## 4. Verify sign-in

1. Start the Laravel API and React frontend using the instructions in the root README.
2. Open the frontend at `http://localhost:5173`.
3. Sign in with a Google account allowed by the OAuth consent-screen audience/testing settings.
4. Confirm the frontend receives a Sanctum token and navigates to the dashboard matching the user's role.

If the backend rejects the credential, check that:
- The frontend and backend use exactly the same Web Client ID.
- The frontend origin is listed in authorized JavaScript origins.
- The Google account is allowed by the consent-screen audience/testing settings.
- The Google account has a verified email address.

Never share Google passwords, OAuth client secrets, private keys, or access tokens in chat or commit them to the repository.
