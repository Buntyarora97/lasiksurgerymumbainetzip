<?php
declare(strict_types=1);

final class LeadController
{
    public function submit(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method not allowed'); }
        Csrf::requireValid();
        $type = ($_POST['lead_type'] ?? 'appointment') === 'contact' ? 'contact' : 'appointment';
        $acceptsJson = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $isEligibilityQuiz = ($_POST['quiz_submission'] ?? '') === '1';
        $whatsappOptIn = ($_POST['whatsapp_opt_in'] ?? '') === '1';
        $back = $type === 'contact' ? '/contact-us' : '/book-lasik-evaluation';
        if (!empty($_POST['website'])) { Flash::set('success', 'Your request has been received.'); $_SESSION['_submitted'] = true; redirect('/thank-you'); }
        $form = ['name' => Validator::text($_POST['name'] ?? '', 120), 'phone' => Validator::text($_POST['phone'] ?? '', 30), 'email' => Validator::text($_POST['email'] ?? '', 190), 'interest' => Validator::text($_POST['interest'] ?? '', 80), 'preferred_callback' => Validator::text($_POST['preferred_callback'] ?? '', 80), 'message' => Validator::text($_POST['message'] ?? '', 1500), 'consent' => !empty($_POST['consent']) && $_POST['consent'] === '1' ? 1 : 0];
        $errors = [];
        if (strlen($form['name']) < 2 || !preg_match("/^[\p{L}\p{M} .'-]+$/u", $form['name'])) $errors['name'] = 'Enter your full name using letters and standard punctuation.';
        $phone = Validator::phone($form['phone']); if (!$phone) $errors['phone'] = 'Enter a valid 10-digit Indian mobile number, with or without +91.';
        $email = Validator::email($form['email']); if ($email === false) $errors['email'] = 'Enter a valid email address or leave this field empty.';
        $interests = ['', 'Unsure', 'LASIK', 'Contoura', 'ICL', 'Other']; if (!in_array($form['interest'], $interests, true)) $errors['interest'] = 'Choose a valid procedure interest.';
        if (!$form['consent']) $errors['consent'] = 'Please consent to being contacted about this enquiry.';
        if ($isEligibilityQuiz && !$whatsappOptIn) $errors['whatsapp_opt_in'] = 'Please confirm the WhatsApp summary request.';
        if (!Lead::allowed('lead:' . $type, 5)) $errors['general'] = 'The enquiry service is unavailable or too many attempts were made. Please call +91 93729 47075.';
        if ($errors) {
            if ($acceptsJson) self::respondJson(['ok' => false, 'message' => $errors['general'] ?? 'Please check your name, mobile number and consent, then try again.'], 422);
            $_SESSION['_form_old'] = $form; $_SESSION['_form_errors'] = $errors; Flash::set('error', 'Please correct the highlighted fields.'); redirect($back);
        }
        $message = $isEligibilityQuiz
            ? 'Eligibility check completed; quiz answers were not sent or stored. WhatsApp summary opt-in: yes.'
            : ($form['message'] ?: null);
        $data = ['lead_type' => $type, 'name' => $form['name'], 'phone' => $phone, 'email' => $email, 'interest' => $form['interest'] ?: null, 'preferred_callback' => $form['preferred_callback'] ?: null, 'message' => $message, 'consent' => 1, 'referral_page' => Validator::text($_POST['referral_page'] ?? $back, 255), 'campaign_source' => self::campaign('utm_source'), 'campaign_medium' => self::campaign('utm_medium')];
        try {
            $id = Lead::create($data); Lead::notify($id, $data);
            if ($acceptsJson) self::respondJson(['ok' => true], 200);
            $_SESSION['_submitted'] = true; Flash::set('success', 'Your request has been received.'); redirect('/thank-you');
        } catch (Throwable $e) {
            error_log('Lead submission failed: ' . $e->getMessage());
            if ($acceptsJson) self::respondJson(['ok' => false, 'message' => 'We could not save your enquiry right now. Please call +91 93729 47075.'], 500);
            $_SESSION['_form_old'] = $form; $_SESSION['_form_errors'] = ['general' => 'We could not save your enquiry right now. Please call +91 93729 47075 or WhatsApp the clinic.']; redirect($back);
        }
    }
    private static function respondJson(array $data, int $status): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo Seo::json($data);
        exit;
    }
    private static function campaign(string $key): ?string
    {
        $value = Validator::text($_POST[$key] ?? '', 100);
        return preg_match('/^[A-Za-z0-9_.-]*$/', $value) && $value !== '' ? $value : null;
    }
}
