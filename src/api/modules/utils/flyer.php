<?php
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/config/utils.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/config/configurations.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/config/database.php";
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/modules/utils/email.php";


class FlyerManagement {

    /**
     * This method will fetch client details of store.
     * @param store_id
     * @return array
     */
    private static function fetch_client_detail_of_store(int $store_id): array {
        try {
            $db = get_db_instance();
            $query = <<<'EOS'
            SELECT DISTINCT 
                client_id
            FROM
                sales_invoice 
            WHERE 
                store_id = :store_id;
            EOS;

            $statement = $db -> prepare($query);
            $statement -> execute([':store_id' => $store_id]);
            $results = $statement -> fetchAll(PDO::FETCH_ASSOC);
            $client_ids = [];
            foreach($results as $result) {
                $client_ids []= $result['client_id'];
            }
            
            // Fetch CLient Details
            $query = <<<'EOS'
            SELECT 
                `id`,
                `name`,
                `email_id`
            FROM
                clients 
            WHERE 
                id IN (:placeholder);
            EOS;

            $results = Utils::mysql_in_placeholder_pdo_substitute($client_ids, $query);
            $query = $results['query'];
            $values = $results['values'];
            
            $statement = $db -> prepare($query);
            $statement -> execute($values);
            $client_details = $statement -> fetchAll(PDO::FETCH_ASSOC);

            $valid_clients = [];
            foreach($client_details as $c) {
                if(isset($c['email_id'][0])) $valid_clients[]= [
                    'name' => $c['name'],
                    'email_id' => $c['email_id'],
                ];
            }
            return $valid_clients;
        }
        catch(Exception $e) {
            echo $e -> getMessage();
            return [];
        }
    }

    /**
     * This method will send flyer to clients of the given store.
     * @param store_id
     * @param subject
     * @param content
     * @param path_to_attachments
     * @param client_details
     */
    public static function send_flyer(int $store_id, string $subject, string $content, ?array $path_to_attachments=null, array $client_details = []): void {

        // Fetch client details
        if(count($client_details) < 1) $client_details = self::fetch_client_detail_of_store($store_id);
        
        $no_of_clients = count($client_details);

        // Test
        $index = 0;
        $limit = $index + 20;
    
        for(;$index < $limit; ++$index) {
            if(isset($client_details[$index]) === false) break;
            $client = $client_details[$index];
            Email::send(
                subject: $subject,
                recipient_email: $client['email_id'],
                recipient_name: $client['name'],
                content: $content,
                path_to_attachments: $path_to_attachments,
                store_id: $store_id,
                additional_email_addresses: null,
                is_html: true,
                add_cc: false,
            );
            echo "$index<br>";
        }
        
        echo "<br><br><br>Done: $index / $no_of_clients";
    }
}

?>