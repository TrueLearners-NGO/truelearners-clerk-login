<?php
// This file is part of Moodle - http://moodle.org/
require(__DIR__ . '/../../config.php');

use local_tlentry\local\issuer as issuer_helper;

$step = optional_param('step', '', PARAM_ALPHA);
$enabled = (bool)get_config('local_tlentry', 'enabled');
$showgoogle = get_config('local_tlentry', 'showgoogle') !== '0';
$showoldlogin = get_config('local_tlentry', 'showoldlogin') !== '0';

if (!$enabled) {
    redirect(new moodle_url('/login/index.php', ['loginredirect' => 0]));
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/tlentry/index.php', ['step' => $step]));
$PAGE->set_pagelayout('login');
$PAGE->set_title(format_string(get_config('local_tlentry', 'heading') ?: get_string('gatewaytitle', 'local_tlentry')));
$PAGE->set_heading('');
$PAGE->add_body_class('local-tlentry-page');
$PAGE->requires->css(new moodle_url('/local/tlentry/styles.css'));

// Moodle handles OAuth state and session validation.
$issuerconfig = [
    'google' => ['id' => (int)get_config('local_tlentry', 'googleissuer'), 'label' => get_config('local_tlentry', 'googlebutton') ?: get_string('googlelabel', 'local_tlentry')],
    'clerk' => ['id' => (int)get_config('local_tlentry', 'clerkissuer'), 'label' => get_config('local_tlentry', 'clerkbutton') ?: get_string('clerklabel', 'local_tlentry')],
    'auth0' => ['id' => (int)get_config('local_tlentry', 'auth0issuer'), 'label' => get_config('local_tlentry', 'auth0button') ?: get_string('auth0label', 'local_tlentry')],
];
$provider = optional_param('provider', '', PARAM_ALPHANUMEXT);
if ($provider !== '') {
    require_sesskey();
    if (!array_key_exists($provider, $issuerconfig)) {
        throw new moodle_exception('invalidparameter');
    }
    $selected = issuer_helper::get_available($issuerconfig[$provider]['id']);
    if (!$selected || !is_enabled_auth('oauth2')) {
        redirect(new moodle_url('/local/tlentry/index.php', ['step' => $provider === 'auth0' ? '' : 'student']), get_string('unavailable', 'local_tlentry'), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect(new moodle_url('/auth/oauth2/login.php', [
        'id' => $selected->get('id'),
        'sesskey' => sesskey(),
        'wantsurl' => '/',
    ]));
}

$defaults = [
    'primarycolor' => '#244A3D', 'accentcolor' => '#B9654B', 'cardcolor' => '#FFFFFF',
    'textcolor' => '#202421', 'mutedcolor' => '#68716B', 'pagecolor' => '#F7F5F0',
];
$cssvars = [];
foreach ($defaults as $key => $default) {
    $value = (string)(get_config('local_tlentry', $key) ?: $default);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
        $cssvars[] = '--tl-' . $key . ':' . $value;
    }
}
$logo = trim((string)get_config('local_tlentry', 'logourl'));
$heading = get_config('local_tlentry', 'heading') ?: get_string('gatewaytitle', 'local_tlentry');
$subtitle = get_config('local_tlentry', 'subtitle') ?: get_string('gatewaysubtitle', 'local_tlentry');
$studenttitle = get_config('local_tlentry', 'studenttitle') ?: get_string('studenttitle', 'local_tlentry');
$studentdesc = get_config('local_tlentry', 'studentdescription') ?: get_string('studentdescription', 'local_tlentry');
$stafftitle = get_config('local_tlentry', 'stafftitle') ?: get_string('stafftitle', 'local_tlentry');
$staffdesc = get_config('local_tlentry', 'staffdescription') ?: get_string('staffdescription', 'local_tlentry');

$studentstep = ($step === 'student');
echo $OUTPUT->header();
echo html_writer::start_div('tl-shell', ['style' => implode(';', $cssvars)]);
echo html_writer::start_div('tl-panel');
if ($logo !== '' && clean_param($logo, PARAM_URL) === $logo) {
    echo html_writer::tag('img', '', ['class' => 'tl-logo', 'src' => $logo, 'alt' => 'TrueLearners']);
} else {
    echo html_writer::tag('div', 'TL', ['class' => 'tl-mark', 'aria-hidden' => 'true']);
}
echo html_writer::tag('h1', format_string($studentstep ? get_string('choosemethod', 'local_tlentry') : $heading), ['class' => 'tl-heading']);
echo html_writer::tag('p', format_string($subtitle), ['class' => 'tl-subtitle']);

if ($studentstep) {
    echo html_writer::start_div('tl-grid tl-grid-methods');
    foreach (['google', 'clerk'] as $key) {
        if ($key === 'google' && !$showgoogle) {
            continue;
        }
        $available = issuer_helper::get_available($issuerconfig[$key]['id']) && is_enabled_auth('oauth2');
        $label = format_string($issuerconfig[$key]['label']);
        if ($available) {
            $url = new moodle_url('/local/tlentry/index.php', ['provider' => $key, 'sesskey' => sesskey()]);
            echo html_writer::link($url, html_writer::tag('span', $key === 'google' ? 'G' : 'M', ['class' => 'tl-provider-mark']) .
                html_writer::tag('span', $label, ['class' => 'tl-card-title']) . html_writer::tag('span', 'Continue', ['class' => 'tl-card-arrow']),
                ['class' => 'tl-card tl-method-card', 'aria-label' => $label]);
        } else {
            echo html_writer::tag('div', html_writer::tag('span', $key === 'google' ? 'G' : 'M', ['class' => 'tl-provider-mark']) .
                html_writer::tag('span', $label, ['class' => 'tl-card-title']) . html_writer::tag('span', get_string('unavailable', 'local_tlentry'), ['class' => 'tl-card-note']),
                ['class' => 'tl-card tl-method-card tl-card-disabled', 'aria-disabled' => 'true']);
        }
    }
    // Keep the original Moodle credential route available to learners enrolled
    // before the new sign-in methods were introduced.
    $legacyurl = new moodle_url('/local/tlentry/oldlogin.php');
    echo html_writer::link($legacyurl,
        html_writer::tag('span', 'Username & password', ['class' => 'tl-card-title']) .
        html_writer::tag('span', 'For learners who enrolled using the original method', ['class' => 'tl-card-desc']),
        ['class' => 'tl-card tl-method-card tl-legacy-method']);
    echo html_writer::end_div();
    echo html_writer::link(new moodle_url('/local/tlentry/index.php'), get_string('back', 'local_tlentry'), ['class' => 'tl-back']);
} else {
    echo html_writer::start_div('tl-grid');
    $studenturl = new moodle_url('/local/tlentry/index.php', ['step' => 'student']);
    echo html_writer::link($studenturl,
        html_writer::tag('span', '✦', ['class' => 'tl-card-icon', 'aria-hidden' => 'true']) .
        html_writer::tag('span', format_string($studenttitle), ['class' => 'tl-card-title']) .
        html_writer::tag('span', format_string($studentdesc), ['class' => 'tl-card-desc']) .
        html_writer::tag('span', 'Choose account type', ['class' => 'tl-card-arrow']), ['class' => 'tl-card']);
    $staffavailable = issuer_helper::get_available($issuerconfig['auth0']['id']) && is_enabled_auth('oauth2');
    if ($staffavailable) {
        $staffurl = new moodle_url('/local/tlentry/index.php', ['provider' => 'auth0', 'sesskey' => sesskey()]);
        echo html_writer::link($staffurl,
            html_writer::tag('span', '◆', ['class' => 'tl-card-icon', 'aria-hidden' => 'true']) .
            html_writer::tag('span', format_string($stafftitle), ['class' => 'tl-card-title']) .
            html_writer::tag('span', format_string($staffdesc), ['class' => 'tl-card-desc']) .
            html_writer::tag('span', 'Continue to staff sign-in', ['class' => 'tl-card-arrow']), ['class' => 'tl-card']);
    } else {
        echo html_writer::tag('div', html_writer::tag('span', '◆', ['class' => 'tl-card-icon']) .
            html_writer::tag('span', format_string($stafftitle), ['class' => 'tl-card-title']) .
            html_writer::tag('span', format_string($staffdesc), ['class' => 'tl-card-desc']) .
            html_writer::tag('span', get_string('unavailable', 'local_tlentry'), ['class' => 'tl-card-note']),
            ['class' => 'tl-card tl-card-disabled', 'aria-disabled' => 'true']);
    }
    echo html_writer::end_div();
}
echo html_writer::tag('p', 'Secure sign-in powered by TrueLearners', ['class' => 'tl-footer']);
$oldloginurl = new moodle_url('/local/tlentry/oldlogin.php');
if ($showoldlogin) {
    echo html_writer::tag('p', html_writer::link($oldloginurl, 'Login the old method', ['class' => 'tl-old-login']), ['class' => 'tl-old-login-wrap']);
}
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
