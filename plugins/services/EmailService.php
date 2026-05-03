<?php
class EmailService {
    private $config;
    private $dsn;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $smtpHost;
    private $smtpPort;
    private $smtpSecure;
    private $smtpAuth;
    private $queue = [];
    private $db;

    public function __construct() {
        $this->loadConfig();
        require_once __DIR__ . '/../../includes/Database.php';
        $this->db = Database::getInstance();
    }

    private function loadConfig() {
        $configFile = __DIR__ . '/config.json';

        if (file_exists($configFile)) {
            $this->config = json_decode(file_get_contents($configFile), true);
        } else {
            $this->config = [
                'smtp' => [
                    'host' => 'smtp.gmail.com',
                    'port' => 587,
                    'secure' => 'tls',
                    'auth' => true,
                    'username' => '',
                    'password' => ''
                ],
                'imap' => [
                    'host' => 'imap.gmail.com',
                    'port' => 993,
                    'secure' => 'ssl',
                    'username' => '',
                    'password' => ''
                ],
                'from' => [
                    'email' => 'noreply@example.com',
                    'name' => 'PHP Login System'
                ],
                'queue' => [
                    'enabled' => true,
                    'max_retries' => 3,
                    'retry_delay' => 300
                ]
            ];
        }

        $this->smtpHost = $this->config['smtp']['host'];
        $this->smtpPort = $this->config['smtp']['port'];
        $this->smtpSecure = $this->config['smtp']['secure'];
        $this->smtpAuth = $this->config['smtp']['auth'];
        $this->username = $this->config['smtp']['username'];
        $this->password = $this->config['smtp']['password'];
        $this->fromEmail = $this->config['from']['email'];
        $this->fromName = $this->config['from']['name'];
    }

    public function saveConfig($config) {
        $this->config = array_merge($this->config, $config);
        $configFile = __DIR__ . '/config.json';

        $dir = dirname($configFile);
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($configFile, json_encode($this->config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return true;
    }

    public function getConfig() {
        return $this->config;
    }

    public function send($to, $subject, $body, $options = []) {
        if ($this->config['queue']['enabled']) {
            return $this->addToQueue($to, $subject, $body, $options);
        }

        return $this->sendDirect($to, $subject, $body, $options);
    }

    private function sendDirect($to, $subject, $body, $options = []) {
        $to = $this->sanitizeEmail($to);

        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=utf-8',
            'From: ' . $this->fromName . ' <' . $this->fromEmail . '>',
            'Reply-To: ' . $this->fromEmail,
            'X-Mailer: PHP/' . phpversion()
        ];

        if (isset($options['cc'])) {
            $headers[] = 'Cc: ' . $options['cc'];
        }

        if (isset($options['bcc'])) {
            $headers[] = 'Bcc: ' . $options['bcc'];
        }

        $result = mail($to, $subject, $body, implode("\r\n", $headers));

        $this->logEmail($to, $subject, $result ? 'sent' : 'failed');

        return $result;
    }

    public function sendSMTP($to, $subject, $body, $options = []) {
        $to = $this->sanitizeEmail($to);

        if (!function_exists('fsockopen')) {
            throw new Exception('fsockopen函数不可用');
        }

        $host = $this->smtpHost;
        $port = $this->smtpPort;
        $secure = $this->smtpSecure;

        $socket = @fsockopen(
            ($secure === 'ssl' ? 'ssl://' : '') . $host,
            $port,
            $errno,
            $errstr,
            30
        );

        if (!$socket) {
            throw new Exception("无法连接到SMTP服务器: {$errstr} ({$errno})");
        }

        $response = fgets($socket, 515);

        if ((int)substr($response, 0, 3) !== 220) {
            throw new Exception("SMTP服务器响应异常: {$response}");
        }

        fputs($socket, "EHLO " . gethostname() . "\r\n");
        $response = fgets($socket, 515);

        if ($this->smtpAuth) {
            fputs($socket, "AUTH LOGIN\r\n");
            $response = fgets($socket, 515);

            if ((int)substr($response, 0, 3) !== 334) {
                throw new Exception("SMTP认证失败: {$response}");
            }

            fputs($socket, base64_encode($this->username) . "\r\n");
            $response = fgets($socket, 515);

            if ((int)substr($response, 0, 3) !== 334) {
                throw new Exception("SMTP用户名验证失败: {$response}");
            }

            fputs($socket, base64_encode($this->password) . "\r\n");
            $response = fgets($socket, 515);

            if ((int)substr($response, 0, 3) !== 235) {
                throw new Exception("SMTP密码验证失败: {$response}");
            }
        }

        fputs($socket, "MAIL FROM: <" . $this->fromEmail . ">\r\n");
        $response = fgets($socket, 515);

        fputs($socket, "RCPT TO: <" . $to . ">\r\n");
        $response = fgets($socket, 515);

        fputs($socket, "DATA\r\n");
        $response = fgets($socket, 515);

        $message = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
        $message .= "To: {$to}\r\n";
        $message .= "Subject: {$subject}\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: text/html; charset=utf-8\r\n";
        $message .= "\r\n";
        $message .= $body;
        $message .= "\r\n.\r\n";

        fputs($socket, $message);
        $response = fgets($socket, 515);

        fputs($socket, "QUIT\r\n");
        fclose($socket);

        $success = (int)substr($response, 0, 3) === 250;
        $this->logEmail($to, $subject, $success ? 'sent' : 'failed');

        return $success;
    }

    private function addToQueue($to, $subject, $body, $options = []) {
        $queueId = $this->generateQueueId();

        $this->db->insert('email_queue', [
            'queue_id' => $queueId,
            'to_email' => $to,
            'subject' => $subject,
            'body' => $body,
            'headers' => json_encode($options),
            'status' => 'pending',
            'attempts' => 0,
            'max_retries' => $this->config['queue']['max_retries'],
            'created_at' => date('Y-m-d H:i:s'),
            'scheduled_at' => date('Y-m-d H:i:s')
        ]);

        return $queueId;
    }

    public function processQueue() {
        $pendingEmails = $this->db->select(
            "SELECT * FROM email_queue
             WHERE status = 'pending' AND attempts < max_retries
             AND scheduled_at <= NOW()
             ORDER BY created_at ASC
             LIMIT 10"
        );

        $processed = 0;
        $failed = 0;

        foreach ($pendingEmails as $email) {
            try {
                $options = json_decode($email['headers'], true) ?? [];
                $this->sendSMTP($email['to_email'], $email['subject'], $email['body'], $options);

                $this->db->update('email_queue',
                    [
                        'status' => 'sent',
                        'sent_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ],
                    'id = :id',
                    ['id' => $email['id']]
                );

                $processed++;
            } catch (Exception $e) {
                $attempts = $email['attempts'] + 1;

                if ($attempts >= $email['max_retries']) {
                    $this->db->update('email_queue',
                        [
                            'status' => 'failed',
                            'error_message' => $e->getMessage(),
                            'attempts' => $attempts,
                            'updated_at' => date('Y-m-d H:i:s')
                        ],
                        'id = :id',
                        ['id' => $email['id']]
                    );
                    $failed++;
                } else {
                    $this->db->update('email_queue',
                        [
                            'attempts' => $attempts,
                            'last_attempt' => date('Y-m-d H:i:s'),
                            'next_retry' => date('Y-m-d H:i:s', time() + $this->config['queue']['retry_delay']),
                            'error_message' => $e->getMessage(),
                            'updated_at' => date('Y-m-d H:i:s')
                        ],
                        'id = :id',
                        ['id' => $email['id']]
                    );
                }
            }
        }

        return [
            'processed' => $processed,
            'failed' => $failed,
            'total' => count($pendingEmails)
        ];
    }

    public function retryFailed($queueId) {
        $this->db->update('email_queue',
            [
                'status' => 'pending',
                'attempts' => 0,
                'error_message' => null,
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'queue_id = :queue_id',
            ['queue_id' => $queueId]
        );
        return true;
    }

    public function getQueueStatus($queueId = null) {
        if ($queueId) {
            return $this->db->selectOne(
                "SELECT * FROM email_queue WHERE queue_id = :queue_id",
                ['queue_id' => $queueId]
            );
        }

        return [
            'pending' => $this->db->selectOne("SELECT COUNT(*) as count FROM email_queue WHERE status = 'pending'")['count'],
            'sent' => $this->db->selectOne("SELECT COUNT(*) as count FROM email_queue WHERE status = 'sent'")['count'],
            'failed' => $this->db->selectOne("SELECT COUNT(*) as count FROM email_queue WHERE status = 'failed'")['count'],
        ];
    }

    public function getQueueList($status = null, $page = 1, $perPage = 20) {
        $offset = ($page - 1) * $perPage;

        $where = '';
        $params = [];

        if ($status) {
            $where = 'WHERE status = :status';
            $params['status'] = $status;
        }

        $emails = $this->db->select(
            "SELECT * FROM email_queue {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $total = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM email_queue {$where}",
            $params
        );

        return [
            'emails' => $emails,
            'total' => $total['count'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total['count'] / $perPage)
        ];
    }

    public function sendVerificationEmail($to, $token) {
        $verifyUrl = defined('SITE_URL') ? SITE_URL : 'http://localhost';
        $verifyUrl .= '/verify.php?token=' . $token;

        $subject = '验证您的邮箱地址';
        $body = $this->getEmailTemplate('verification', [
            'verify_url' => $verifyUrl,
            'site_name' => defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'
        ]);

        return $this->send($to, $subject, $body);
    }

    public function sendPasswordResetEmail($to, $token) {
        $resetUrl = defined('SITE_URL') ? SITE_URL : 'http://localhost';
        $resetUrl .= '/reset_password.php?token=' . $token . '&email=' . urlencode($to);

        $subject = '重置您的密码';
        $body = $this->getEmailTemplate('password_reset', [
            'reset_url' => $resetUrl,
            'site_name' => defined('SITE_NAME') ? SITE_NAME : 'PHP登录系统'
        ]);

        return $this->send($to, $subject, $body);
    }

    private function getEmailTemplate($type, $data) {
        $templates = [
            'verification' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                    <h2 style="color: #4a90e2;">验证您的邮箱地址</h2>
                    <p>您好，</p>
                    <p>感谢您注册！请点击下面的链接验证您的邮箱地址：</p>
                    <p style="margin: 30px 0;">
                        <a href="{verify_url}" style="background-color: #4a90e2; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px;">验证邮箱</a>
                    </p>
                    <p>或者复制以下链接到浏览器：</p>
                    <p style="word-break: break-all; color: #666;">{verify_url}</p>
                    <p style="color: #999; font-size: 12px;">此链接有效期为24小时。</p>
                </div>
            ',
            'password_reset' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                    <h2 style="color: #4a90e2;">重置您的密码</h2>
                    <p>您好，</p>
                    <p>我们收到了您的密码重置请求。请点击下面的链接设置新密码：</p>
                    <p style="margin: 30px 0;">
                        <a href="{reset_url}" style="background-color: #4a90e2; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px;">重置密码</a>
                    </p>
                    <p>或者复制以下链接到浏览器：</p>
                    <p style="word-break: break-all; color: #666;">{reset_url}</p>
                    <p style="color: #999; font-size: 12px;">此链接有效期为1小时，如果您没有请求重置密码，请忽略此邮件。</p>
                </div>
            '
        ];

        $template = $templates[$type] ?? '';
        foreach ($data as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }

        return $template;
    }

    private function sanitizeEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }

    private function generateQueueId() {
        return md5(uniqid(rand(), true)) . '-' . time();
    }

    private function logEmail($to, $subject, $status) {
        $logDir = __DIR__ . '/../../logs';
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/email.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] To: {$to} | Subject: {$subject} | Status: {$status}\n";

        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }

    public function testConnection() {
        try {
            if (!function_exists('fsockopen')) {
                return ['success' => false, 'message' => 'fsockopen函数不可用'];
            }

            $socket = @fsockopen(
                ($this->smtpSecure === 'ssl' ? 'ssl://' : '') . $this->smtpHost,
                $this->smtpPort,
                $errno,
                $errstr,
                30
            );

            if (!$socket) {
                return ['success' => false, 'message' => "无法连接到SMTP服务器: {$errstr} ({$errno})"];
            }

            $response = fgets($socket, 515);
            fclose($socket);

            if ((int)substr($response, 0, 3) === 220) {
                return ['success' => true, 'message' => 'SMTP服务器连接成功'];
            }

            return ['success' => false, 'message' => 'SMTP服务器响应异常'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
