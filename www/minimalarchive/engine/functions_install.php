<?php
if (!defined('minimalarchive')) {
    redirect('/');
}

/**
 * Return sanitized form array
 * @param  array $args
 * @return array
 */
function get_sanitizedform(array $args): array
{
    if (!count($args)) {
        return [];
    }
    return [
        'email' => isset($args['email']) ? sanitize_email($args['email']) : null,
        'password' => isset($args['password']) ? sanitize_password($args['password']) : null,
        'title' => isset($args['title']) ? sanitize_text($args['title']) : null,
        'imagesfolder' => sanitize_image_folder($args['imagesfolder'] ?? $args['imagefolder'] ?? null),
        'description' => isset($args['description']) ? sanitize_text($args['description']) : null,
        'note' => isset($args['note']) ? sanitize_text($args['note']) : null,
        'sortorder' => isset($args['sortorder']) && in_array($args['sortorder'], ['asc', 'desc', 'custom']) ? $args['sortorder'] : 'asc',
        'favicon' => isset($_FILES['favicon']) && strlen($_FILES['favicon']['name']) ? $_FILES['favicon'] : null,
        'socialimage' => isset($_FILES['socialimage']) && $_FILES['socialimage']['name'] ? $_FILES['socialimage'] : null,
    ];
}

/**
 * Check mandatory form fields
 * @param  array $args
 * @return void
 * @throws Exception
 */
function check_form($args)
{
    $required = array(
        'email',
        'password',
        'title'
    );
    foreach ($required as $item) {
        if (null === $args[$item]) {
            throw new Exception("no_$item", 1);
        }
    }
    try {
        check_password($args['password']);
    } catch (Exception $e) {
        throw $e;
    }
    try {
        folder_is_writable(ROOT_FOLDER . DS . $args['imagesfolder']);
    } catch (Exception $e) {
        throw $e;
    }
    if (null !== $args['socialimage']) {
        try {
            check_uploadedfile($args['socialimage']);
        } catch (Exception $e) {
            throw $e;
        }
    }
    if (null !== $args['favicon']) {
        try {
            check_uploadedfile($args['favicon']);
        } catch (Exception $e) {
            throw $e;
        }
    }
}

/**
 * Create account on file
 * @param  string $email
 * @param  string $password
 * @return boolean
 * @throws Exception
 */
function create_accountfile($email, $password)
{
    try {
        if (file_exists(DEFAULT_ACCOUNTFILE)) {
            throw new Exception("account_exists", 1);
        }
        ensure_var_folder();
        $hashedPass = password_hash($password, PASSWORD_DEFAULT);
        $hashedEmail = password_hash($email, PASSWORD_DEFAULT);
        $file = fopen(DEFAULT_ACCOUNTFILE, "w");
        fwrite($file, "$hashedEmail\n$hashedPass");
        fclose($file);
        return true;
    } catch (Exception $e) {
        throw new Exception($e->getMessage(), $e->getCode());
    }
}

/**
 * Create metafile with data
 * @param  array $args
 * @return boolean
 * @throws Exception
 */
function create_metafile($args)
{
    try {
        $exclusion = array(
            'email',
            'password'
        );
        $images = array(
            'favicon',
            'socialimage'
        );
        $dir = ROOT_FOLDER;
        $filename = DEFAULT_METAFILE;
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = fopen($filename, "w");
        foreach ($args as $key => $value) {
            if (!in_array($key, $exclusion)) {
                if (in_array($key, $images) && $args[$key]) {
                    fwrite($file, $key . ": " . $key . "." . pathinfo($args[$key]['name'], PATHINFO_EXTENSION) . "\n");
                } else {
                    fwrite($file, "$key: $value\n");
                }
            }
        }
        fclose($file);
        return true;
    } catch (Exception $e) {
        throw new Exception($e->getMessage(), $e->getCode());
    }
}

/**
 * Create image folder
 * @return void
 * @throws Exception
 */
function create_imagefolder()
{
    try {
        $dir = DEFAULT_IMAGEFOLDER;
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Process installation form, creating folders and files.
 * Deletes created files on failure.
 * @param  array $args
 * @return void
 * @throws Exception
 */
function process_form($args)
{
    try {
        $form = get_sanitizedform($args);
        check_form($form);
        $files = array('favicon', 'socialimage');
        foreach ($files as $file) {
            if (null !== $form[$file]) {
                $correctFilename = save_file($form[$file], $file . "." . pathinfo($form[$file]['name'], PATHINFO_EXTENSION), ASSETS_FOLDER . DS . 'images', true);
                $form[$file]['name'] = $correctFilename ? $correctFilename : $form[$file]['name'];
            }
        }
        create_accountfile($form['email'], $form['password']);
        create_metafile($form);
        create_imagefolder();
    } catch (Exception $e) {
        uninstall(true);
        clean_installation();
        throw $e;
    }
}
