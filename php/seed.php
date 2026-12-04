<?php
/**
 * Seed derivation — every limit and timer comes from the student number.
 *
 *   D1 = second-to-last digit, D2 = last digit
 *
 * Change only `seed.student_no` in config.php; all values below follow.
 */
declare(strict_types=1);

function nb_auth_question_bank(): array
{
    return [
        1 => 'What was the name of your first pet?',
        2 => 'Who was your best friend in elementary school?',
        3 => 'Who was your favorite teacher in high school?',
        4 => 'What is your mother’s maiden first name?',
        5 => 'What street did you live on in Grade 1?',
        6 => 'What was the first song you learned by heart?',
        7 => 'What was the name of your elementary school?',
        8 => 'What dish did you cook for the first time?',
    ];
}

function nb_seed(): array
{
    static $params = null;
    if ($params !== null) {
        return $params;
    }

    // The student number lives in the private config only. Nothing here silently
    // substitutes another student's number: if it is missing or malformed we stop.
    $studentNo = (string) nb_config('seed.student_no', '');
    $digits = preg_replace('/\D/', '', $studentNo) ?? '';
    if ($studentNo === '' || strlen($digits) < 2) {
        throw new RuntimeException(
            'seed.student_no is not configured. Set it in config.php; only the last two '
            . 'digits matter (D1 = second-to-last, D2 = last).'
        );
    }
    $d1 = (int) substr($digits, -2, 1);
    $d2 = (int) substr($digits, -1, 1);

    // Values for D1 = 5, D2 = 6 (student number ending in 56):
    //   username 8-17, password min 10, name max 26, Forgot Password after 3,
    //   lockout 20/40/80 s, OTP 3 min, idle 5 min, IP threshold 14, questions Q7/Q2/Q4.
    $qA = ($d2 % 8) + 1;
    $qB = (($d2 + 3) % 8) + 1;
    $qC = (($d2 + 5) % 8) + 1;

    $params = [
        'student_no'       => $studentNo,
        'd1'               => $d1,
        'd2'               => $d2,
        'username_min'     => 6 + ($d1 % 3),
        'username_max'     => 16 + ($d2 % 5),
        'password_min'     => 8 + ($d2 % 4),
        'password_max'     => 64,
        'name_max'         => 20 + $d2,
        'forgot_after'     => 2 + ($d1 % 2),
        'lock_tier1'       => 15 + $d1,
        'lock_tier2'       => 30 + (2 * $d1),
        'lock_tier3'       => 60 + (4 * $d1),
        'otp_minutes'      => 3 + ($d2 % 3),
        'idle_minutes'     => 5 + ($d1 % 5),
        'ip_threshold'     => 8 + $d2,
        'ip_window_minutes'=> 10,
        'ip_block_minutes' => 10,
        'otp_max_attempts' => 3,
        'otp_resend_seconds' => 60,
        'otp_resend_limit'   => 3,
        'otp_resend_window'  => 15,
        'question_a'       => $qA,
        'question_b'       => $qB,
        'question_c'       => $qC,
    ];
    return $params;
}

/** The three seeded security questions, in order, as id => text. */
function nb_seeded_questions(): array
{
    $bank = nb_auth_question_bank();
    $seed = nb_seed();
    return [
        $seed['question_a'] => $bank[$seed['question_a']],
        $seed['question_b'] => $bank[$seed['question_b']],
        $seed['question_c'] => $bank[$seed['question_c']],
    ];
}