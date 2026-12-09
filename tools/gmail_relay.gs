/**
 * SafeMed email relay: lets the website send emails FROM YOUR OWN GMAIL.
 *
 * Why: Render's free plan blocks normal email sending (SMTP), and services like
 * Mailjet cannot send "as" an @gmail.com address without it landing in spam or
 * being blocked. Google Apps Script sends real Gmail over HTTPS, for free.
 *
 * Setup (once, about 5 minutes) - see README "Customer emails":
 *  1. Go to script.google.com while logged in to the Gmail you want to send from.
 *  2. New project -> delete everything -> paste this whole file -> Save.
 *  3. Choose the function "authorize" at the top and press Run. Allow access
 *     (Advanced -> Go to project -> Allow). You get a test email.
 *  4. Deploy -> New deployment -> type "Web app".
 *       Execute as: Me      Who has access: Anyone      -> Deploy
 *  5. Copy the Web app URL. In Render -> Environment add:
 *       GOOGLE_SCRIPT_URL    = the Web app URL
 *       GOOGLE_SCRIPT_SECRET = the SECRET below (exactly)
 *
 * Keep the SECRET private: only the website should know it.
 */
const SECRET = 'PUT-A-LONG-RANDOM-SECRET-HERE';   // same value as GOOGLE_SCRIPT_SECRET in Render

function doPost(e) {
  try {
    const data = JSON.parse(e.postData.contents);
    if (data.secret !== SECRET) {
      return reply({ ok: false, error: 'Wrong GOOGLE_SCRIPT_SECRET.' });
    }
    if (!data.to || !data.subject) {
      return reply({ ok: false, error: 'Missing recipient or subject.' });
    }
    MailApp.sendEmail({
      to: data.to,
      subject: data.subject,
      body: data.text || '',
      htmlBody: data.html || undefined,
      name: data.fromName || 'SafeMed Pharmacy'
    });
    return reply({ ok: true, remaining_today: MailApp.getRemainingDailyQuota() });
  } catch (err) {
    return reply({ ok: false, error: String(err) });
  }
}

// Run this once by hand (step 3) to give the script permission to send email.
function authorize() {
  MailApp.sendEmail(Session.getActiveUser().getEmail(), 'SafeMed email relay is ready',
    'Your SafeMed email relay can send emails. Now deploy it as a Web app (step 4).');
}

function reply(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}
