<?php
class AuthController extends Controller
{
    public function login()
    {
        $this->redirectIfLoggedIn();
        $this->view('auth/login', ['title' => 'Iniciar sesión']);
    }

    public function register()
    {
        $this->redirectIfLoggedIn();
        $this->view('auth/register', ['title' => 'Registrarse']);
    }

    public function createUser()
    {
        ini_set('display_errors', 1);
        error_reporting(E_ALL);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'nombre'     => $_POST['nombre'] ?? '',
                'apellido'   => $_POST['apellido'] ?? '',
                'correo'     => $_POST['correo'] ?? '',
                'edad'       => $_POST['edad'] ?? '',
                'documento'  => $_POST['documento'] ?? '',
                'ciudad'     => $_POST['ciudad'] ?? '',
                'celular'    => $_POST['celular'] ?? '',
                'contrasena' => $_POST['contrasena'] ?? '',
                'rol'        => $_POST['rol'] ?? 'usuario',
            ];

            // Validar código de administrador si aplica
            if ($data['rol'] === 'admin' && ($_POST['codigo_admin'] ?? '') !== 'CLAVE123') {
                echo json_encode(['success' => false, 'message' => 'Código de administrador incorrecto']);
                exit;
            }

            // Validación básica
            foreach ($data as $campo => $valor) {
                if (empty($valor)) {
                    echo json_encode(['success' => false, 'message' => "Campo '\$campo' es obligatorio"]);
                    exit;
                }
            }

            // Hashear la contraseña
            $data['contrasena'] = password_hash($data['contrasena'], PASSWORD_DEFAULT);

            // Guardar con el modelo
            $userModel = $this->model('User');
            if ($userModel->findByCorreo($data['correo'])) {
                echo json_encode(['success' => false, 'message' => 'Ese correo ya está registrado']);
                exit;
            }
            $resultado = $userModel->create($data);

            if ($resultado) {
                echo json_encode(['success' => true, 'message' => 'Registro exitoso. Serás redirigido para iniciar sesión.']);
                exit;
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al registrar usuario']);
                exit;
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            exit;
        }
    }

    public function loginUser()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Obtener y limpiar los datos del formulario
            $correo = trim($_POST['correo'] ?? '');
            $contrasena = trim($_POST['contrasena'] ?? '');

            // Validar que se ingresaron ambos campos
            if (empty($correo) || empty($contrasena)) {
                echo json_encode(['success' => false, 'message' => 'Correo y contraseña requeridos']);
                return;
            }

            // Buscar el usuario por correo
            $userModel = $this->model('User');
            $usuario = $userModel->findByCorreo($correo);

            // Verificar si existe el usuario y si la contraseña coincide
            if (!$usuario || !password_verify($contrasena, $usuario['CONTRASEÑA'])) {
                echo json_encode(['success' => false, 'message' => 'Correo o contraseña incorrectos']);
                return;
            }

            // Iniciar la sesión y guardar los datos del usuario
            session_start();
            $_SESSION['ID_USUARIO'] = $usuario['ID_USUARIO'];
            $_SESSION['NOMBRE'] = $usuario['NOMBRES'];
            $_SESSION['ROL'] = $usuario['ROL'];

            echo json_encode(['success' => true, 'message' => 'Inicio de sesión exitoso']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        }
    }


    public function logout()
    {
        session_start();
        session_destroy();
        header('Location: /petfriend/public/auth/login');
        exit;
    }
}
