<?php
require_once "{$_SERVER['DOCUMENT_ROOT']}/src/api/config/utils.php";

/**
 * DO NOT CHANGE THIS.
 */
define('UPLOAD_DIRECTORY', "{$_SERVER['DOCUMENT_ROOT']}/tmp/");

/**
 * This class defines method for uploading files.
 */
class FileManagement {

    // Tags
    public const TAG_UPLOAD = 'fm_upload';

    private const MAX_RETRY_COUNT = 20;
    private const MAX_FILE_SIZE = 5_242_880;
    private const MAX_FILE_SIZE_IN_MB = self::MAX_FILE_SIZE / 1_048_576;

    /**
     * This method will delete files.
     * @param files
     * @return void
     */
    public static function delete(array &$files): void {
        foreach($files as $file) {
            if(file_exists($file)) unlink($file);
        }
    }

    /**
     * This method will upload file to the directory.
     * @param files
     * @return array
     */
    public static function upload(array $files): array {
        // File paths
        $file_paths = [];

        try {
            // Files count
            $files_count = count($files['name']);

            // File Placeholders
            $unique_file_ids = [];
            
            for($i = 0; $i < $files_count; ++$i) {

                // Filename
                $file_name = $files['name'][$i];

                // Tmp name
                $file_tmp_name = $files['tmp_name'][$i];

                // Check for file size.
                if($files['size'][$i] > self::MAX_FILE_SIZE) throw new Exception('Maximum file size is '.self::MAX_FILE_SIZE_IN_MB.' MB.');

                // File extension
                $file_extension = pathinfo($file_name)['extension'];

                // Check for the presence of file with same token.
                $max_retry_count = 0;
                do {
                    // Generate random token.
                    $random_token = strtoupper(Utils::generate_token(8));

                    // Append File Extension
                    $unique_file_name = "$random_token.$file_extension";

                    // Path to file.
                    $path_to_file = UPLOAD_DIRECTORY. $unique_file_name;

                    // Update counter
                    $max_retry_count += 1;

                    // Check for max retry count
                    if($max_retry_count > self::MAX_RETRY_COUNT) throw new Exception('Unable to create file due to filename clashes.');
                }
                while(file_exists($path_to_file));

                // Add to file.
                $unique_file_ids[]= $unique_file_name;

                // Add to file paths
                $file_paths[]= $path_to_file;

                // Attempt to Move Uploaded File.
                if(move_uploaded_file($file_tmp_name, $path_to_file) !== true) throw new Exception('Unable to move file.');
            }
        
            return [
                'status' => true, 
                'data' => [
                    'file_paths' => $file_paths,
                    'file_names' => $unique_file_ids,
                ],
            ];
        }
        catch(Exception $e) {
            // Perform cleanup
            self::delete($file_paths);
            return ['status' => false, 'message' => $e -> getMessage()];
        }
    }
}
?>