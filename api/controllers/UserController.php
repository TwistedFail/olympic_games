<?php

require_once __DIR__.'/../../../config.php';
require_once __DIR__.'/../models/User.php';
require_once __DIR__.'/../Response.php';

class UserController {

    private User $userModel;

    public function __construct()
    {
        global $hostname, $database, $username, $password;
        $pdo = connectDatabase($hostname, $database, $username, $password);
        $this->userModel = new User($pdo);
    }

    public function index()
    {
        $users = $this->userModel->getAll();
        Response::json($users);
    }

    public function show($id)
    {
        $user = $this->userModel->getById((int)$id);

        if (!$user) {
            Response::json(["error" => "User not found"], 404);
        }

        Response::json($user);
    }

    public function create()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (
            !isset($data["first_name"]) ||
            !isset($data["last_name"]) ||
            !isset($data["email"]) ||
            !isset($data["password"])
        ) {
            Response::json(["error" => "Missing required fields"], 400);
        }

        try {
            $id = $this->userModel->create(
                $data["first_name"],
                $data["last_name"],
                $data["email"],
                $data["password"]
            );

            Response::json([
                "message" => "User created",
                "id" => $id
            ], 201);

        } catch (PDOException $e) {

            if ($e->getCode() == "23000") {
                Response::json(["error" => "Email already exists"], 409);
            }

            Response::json(["error" => "Database error"], 500);
        }
    }

    public function update($id)
    {
        // ...
    }

    public function delete($id)
    {
        // ...
    }
}