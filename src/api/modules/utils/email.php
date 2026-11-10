<?php 
/**
 * This module implements functionality to send email.
 * 
 * https://help.saleshandy.com/article/121-what-is-an-spf-and-how-to-setup
 * https://hostbrook.com/help/phpmailer-settings
 * https://medium.com/@djaho/how-to-create-dkim-keys-and-use-them-with-phpmailer-a6003449c718
 * https://dmarcly.com/tools/dkim-record-checker
 * https://dkimcore.org/tools/
 * https://www.mail-tester.com/
 * 
 */
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/modules/third_party/PHPMailer/src/Exception.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/modules/third_party/PHPMailer/src/PHPMailer.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/modules/third_party/PHPMailer/src/SMTP.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/config/configurations.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/config/validate.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

class Email {
    // Service Used
    private const SERVICE = 'postmarkapp';
    private const FROM_EMAIL = 'abs@abs.company';

    // Username
    private const USERNAME = [
        'postmarkapp' => 'PM-B-broadcast-Zpm9Y7N2du7GHn1Sv-5Z9',
    ][self::SERVICE];

    // Password
    private const APP_ACCESS_KEY = [
        'postmarkapp' => 'Gzi12Uj3bSzD6eRcnLUWSCynET9so28B38Jo',
    ][self::SERVICE];

    // Port 
    private const PORT = [
        'postmarkapp' => 587,
    ][self::SERVICE];

    // Host 
    private const HOST = [
        'postmarkapp' => 'smtp-broadcasts.postmarkapp.com',
    ][self::SERVICE];

    private const DEBUG_STATUS = false;

    /**
     * This method will send email.
     * 
     * @param subject The subject of the email.
     * @param recipient_email Recipient
     * @param recipient_name Name 
     * @param content The email Content.
     * @param path_to_attachments The local(server) path of any file send.
     * @param store_id 
     * @param additional_email_addresses
     * @param is_html 
     * @param add_cc
     * @return array
     */
    public static function send(string $subject, string $recipient_email, string $recipient_name, string $content, int $store_id, ?array $path_to_attachments=null, ?string $additional_email_addresses=null, ?bool $is_html=true, ?bool $add_cc=true) : array {
        /* Return on Localhost */
        if(defined('DISABLE_EMAIL_ON_LOCALHOST')) return ['status' => true];
        try {
            $mail = new PHPMailer(self::DEBUG_STATUS);
            if(self::DEBUG_STATUS) $mail -> SMTPDebug = SMTP::DEBUG_SERVER;
            $mail -> isSMTP();
            $mail -> Host = self::HOST;
            $mail -> Port = self::PORT;
            $mail -> Mailer = 'smtp';
            $mail -> SMTPAuth = true;
            $mail -> SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail -> Username = self::USERNAME;
            $mail -> Password = self::APP_ACCESS_KEY;
            $mail -> IsHTML($is_html);
            $mail -> AddAddress($recipient_email, $recipient_name);

            // Add additional email addresses, if any.
            if(isset($additional_email_addresses)) {
                $email_ids = explode(',', $additional_email_addresses);
                foreach($email_ids as $email_id) {
                    if(Validate::is_email_id(trim($email_id))) $mail -> AddAddress(trim($email_id), $recipient_name);
                }
            }
            $mail -> SetFrom(self::FROM_EMAIL, STORE_DETAILS[$store_id]['email']['from_name'][SYSTEM_INIT_MODE]);
            $mail -> Subject = $subject;
            $mail -> Body = <<<EOS
            $content
            <a href="{{{ pm:unsubscribe }}}" style="text-decoration:none;display:none !important;">Unsubscribe from this list.</a>
            EOS;
            $mail -> Encoding = 'base64';

            // Add BCC 
            if($add_cc) {
                $mail -> addBCC(
                    STORE_DETAILS[$store_id]['email']['bcc'][SYSTEM_INIT_MODE], 
                    STORE_DETAILS[$store_id]['address']['name'],
                );
            }
            
            /* Add Attachment */ 
            /* This will also detect extension and append it if not present in file already. */
            if($path_to_attachments !== null) {
                foreach($path_to_attachments as $attachments) {
                    $file_name = $attachments['filename'];
                    $path_to_attachment = $attachments['path'];
                    $extension = (new SplFileInfo($file_name)) -> getExtension();
                    if(isset($extension[0]) === false) {
                        // Take Extension from Path
                        $extension = (new SplFileInfo($path_to_attachment)) -> getExtension();
                        if(isset($extension[0]) === true) $file_name = "$file_name.$extension";
                    } 
                    $mail -> AddAttachment($path_to_attachment, $file_name);
                }
            }
            
            // Log Error
            $is_sent = $mail -> send() ? true : false;
            if($is_sent === false) {
                $err_msg = $mail -> ErrorInfo;
                throw new Exception($err_msg);
            }

            // All Successful
            return ['status' => $is_sent];
        } catch (Exception $e) {
            return ['status' => false, 'message' => $e -> getMessage()];
        }
    }
}
?>