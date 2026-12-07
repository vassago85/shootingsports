<x-layouts.public title="Delete your account" description="How to delete your ShootingSports account and what happens to your data under POPIA.">
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Legal</p>
                <h1>Delete your ShootingSports account</h1>
                <p>Close your shooter account, remove your personal information from the public register, and sign out of every device. This page is the authoritative description of the deletion process required by the Google Play store listing.</p>
                <p>Last updated: 7 December 2026.</p>
            </div>
        </section>

        <section class="rail">
            <div class="wrap prose">
                <h2>How to request deletion</h2>
                <p>You can request deletion in two ways. Both reach the same workflow and both delete the same data in the same timeframe.</p>

                <h3>From the mobile app (self-service, once available)</h3>
                <p>Open the ShootingSports app, go to <b>Me &rarr; Delete account</b>, confirm, and the account is scheduled for deletion immediately. This path is rolling out with the first public release of the Android app; until then, use the email route below.</p>

                <h3>By email (available now)</h3>
                <p>Send an email from the address on your account to <a href="mailto:privacy@shootingsports.co.za?subject=Delete%20my%20account">privacy@shootingsports.co.za</a> with the subject <b>&ldquo;Delete my account&rdquo;</b>. We acknowledge within two (2) business days and complete the request within thirty (30) days, which is the POPIA deadline. You do not need to install the app to use this route, and you do not need a signed-in account on the website.</p>
                <p>If you no longer have access to the original email address, <a href="{{ route('contact') }}">send us an enquiry</a> from the website contact form and we will verify your identity before processing.</p>

                <h2>What gets deleted</h2>
                <p>When the deletion runs, every row the account owns is soft-deleted immediately and hard-deleted thirty (30) days later. That includes:</p>
                <ul>
                    <li>your profile (name, email, display name, province, profile picture);</li>
                    <li>saved matches, follows, and saved searches;</li>
                    <li>your attendance log and any personal notes attached to it;</li>
                    <li>device tokens registered for push notifications;</li>
                    <li>personal access tokens and the current session on every device;</li>
                    <li>notification preferences and in-app settings;</li>
                    <li>any pending match enquiries you submitted.</li>
                </ul>
                <p>Within the thirty-day window you can <a href="{{ route('contact') }}">send us an enquiry</a> to restore the account. After the window closes the data is gone and cannot be recovered.</p>

                <h2>What may be kept, and why</h2>
                <p>A narrow set of records survives the purge only where South African law requires it:</p>
                <ul>
                    <li>invoice and tax records for any past Pro subscription (SARS retention, currently five years);</li>
                    <li>Paystack payment records for any entry fee you paid through the site (SARS retention, currently five years);</li>
                    <li>safety or dispute records linked to a reported incident, if retention is needed to resolve the dispute.</li>
                </ul>
                <p>These records are kept only for the relevant retention period, are not used for marketing or personalisation, and are not linked back to a live account.</p>

                <h2>If you manage a club, shop, range, or are a match director</h2>
                <p>You must hand those listings over before you can delete your account. The mobile app and the website block the delete action and list exactly what needs to be transferred: another owner on the organisation, another approved match director for your matches, or a staff takeover. <a href="{{ route('contact') }}">Send us an enquiry</a> if you need staff to accept the hand-over.</p>

                <h2>Related policies</h2>
                <ul>
                    <li><a href="{{ route('privacy') }}">Privacy &amp; POPIA notice</a> &mdash; what personal information we hold and how we handle it.</li>
                    <li><a href="{{ route('terms') }}">Terms of Use</a> &mdash; section 17 restates the deletion mechanics in the context of our terms.</li>
                </ul>
            </div>
        </section>
    </main>
</x-layouts.public>
