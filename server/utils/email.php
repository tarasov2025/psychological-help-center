<?php
/**
 * Утилита для отправки email в центре психологии и консультирования
 */


/**
 * Отправка email для сброса пароля
 * @param string $to Email получателя
 * @param string $firstName Имя получателя
 * @param string $resetLink Ссылка для сброса пароля
 * @return bool Результат отправки
 */
function sendPasswordResetEmail($to, $firstName, $resetLink) {
    $subject = "Сброс пароля в Центре психологии и консультирования";
    
    $message = "
    <html>
    <head>
        <title>Сброс пароля</title>
    </head>
    <body>
        <h2>Здравствуйте, {$firstName}!</h2>
        <p>Вы запросили сброс пароля для вашего аккаунта в Центре психологии и консультирования.</p>
        <p>Для сброса пароля, пожалуйста, перейдите по следующей ссылке:</p>
        <p><a href='{$resetLink}'>Сбросить пароль</a></p>
        <p>Ссылка действительна в течение 1 часа.</p>
        <p>Если вы не запрашивали сброс пароля, просто проигнорируйте это сообщение.</p>
        <br>
        <p>С уважением,<br>Команда Центра психологии и консультирования</p>
    </body>
    </html>
    ";
    
    // Заголовки email
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: noreply@psychology-center.ru\r\n";
    
    // Отправляем email
    return mail($to, $subject, $message, $headers);
}

/**
 * Отправка уведомления о новой записи на консультацию
 * @param string $to Email получателя
 * @param string $firstName Имя получателя
 * @param array $consultationData Данные о консультации
 * @return bool Результат отправки
 */
function sendConsultationNotification($to, $firstName, $consultationData) {
    $subject = "Новая запись на консультацию в Центре психологии и консультирования";
    
    $message = "
    <html>
    <head>
        <title>Новая запись на консультацию</title>
    </head>
    <body>
        <h2>Здравствуйте, {$firstName}!</h2>
        <p>Вы записаны на консультацию в Центре психологии и консультирования.</p>
        <p><strong>Дата:</strong> {$consultationData['date']}</p>
        <p><strong>Время:</strong> {$consultationData['time']}</p>
        <p><strong>Администратор:</strong> {$consultationData['specialist']}</p>
        ";
    
    if (!empty($consultationData['notes'])) {
        $message .= "<p><strong>Примечания:</strong> {$consultationData['notes']}</p>";
    }
    
    $message .= "
        <p>Пожалуйста, приходите за 10 минут до начала консультации.</p>
        <br>
        <p>С уважением,<br>Команда Центра психологии и консультирования</p>
    </body>
    </html>
    ";
    
    // Заголовки email
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: noreply@psychology-center.ru\r\n";
    
    // Отправляем email
    return mail($to, $subject, $message, $headers);
}
?>