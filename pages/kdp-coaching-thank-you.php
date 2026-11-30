<?php
$kcpProgram = mb_substr(trim((string) ($_GET['program'] ?? '')), 0, 120);
$kcpValue = 0;
foreach (['Program 1' => 1150, 'Program 2' => 1750, 'Program 3' => 2650] as $kcpPrefix => $kcpPrice) {
    if (strpos($kcpProgram, $kcpPrefix) === 0) { $kcpValue = $kcpPrice; }
}
?>
<main class="pt-16 md:pt-24">
    <section class="py-16 md:py-24 bg-background">
        <div class="container mx-auto px-4">
            <div class="max-w-2xl mx-auto text-center">
                <p class="text-sm font-semibold uppercase tracking-wide text-muted-foreground mb-3">Request received</p>
                <h1 class="text-3xl md:text-5xl font-bold text-foreground mb-6">Thank you. We've got your request.</h1>
                <p class="text-lg text-muted-foreground mb-4">Our team will contact you soon to schedule your free strategy call<?= $kcpProgram !== '' ? ' about <strong>' . e($kcpProgram) . '</strong>' : '' ?>. Please check your inbox and spam folder.</p>
                <p class="text-base text-muted-foreground mb-8">Want a faster reply? Message us on <a class="underline underline-offset-4 font-semibold" href="https://wa.me/17208034953" rel="noopener" target="_blank">WhatsApp (+1 720-803-4953)</a>.</p>
                <div class="flex flex-wrap gap-3 justify-center">
                    <a class="inline-flex items-center justify-center rounded-md px-6 py-3 font-semibold bg-foreground text-background" href="<?= url('/kdp-coaching-program') ?>">Back to the KDP Coaching Program</a>
                    <a class="inline-flex items-center justify-center rounded-md px-6 py-3 font-semibold border border-foreground" href="<?= url('/blog') ?>">Read our free KDP guides</a>
                </div>
            </div>
        </div>
    </section>
</main>
<script>
window.addEventListener('load', function () {
    if (typeof window.gtag === 'function') {
        window.gtag('event', 'generate_lead', { currency: 'USD', value: <?= (int) $kcpValue ?>, lead_source: 'kdp_coaching_program' });
    }
});
</script>
