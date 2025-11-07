<?php
// Cargar el modelo de Admin
include_once "app/models/AdminModel.php";
// Cargar el modelo de Auth (para validación de correo)
include_once "app/models/AuthModel.php";


class AdminController {
    private $model;
    private $connection;
    private $authModel; // Para validaciones cruzadas

    // Constructor: recibe la conexión y crea los modelos
    public function __construct($connection) {
        $this->connection = $connection;
        $this->model = new AdminModel($connection); // Usa el nuevo AdminModel
        $this->authModel = new AuthModel($connection); // Para verificarCorreoExistente
    }

    /**
     * --- ACTUALIZADO: Usa la plantilla ---
     * Muestra el dashboard principal del Administrador
     */
    public function dashboard() {
        // (El index.php ya validó la sesión)
        
        $pageTitle = "Dashboard";
        $activePage = 'dashboard';
        // Esta es la vista que se inyectará en la plantilla
        $viewToLoad = 'app/views/view_dashboard_content_admin.php'; // <--- Crearemos esta vista
        
        // Cargar la plantilla principal del admin
        include_once 'app/views/admin/layout_admin.php';
    }

    // --- ACCIONES DE ADMINISTRADOR (CRUD Médicos) ---

    /**
     * --- ACTUALIZADO: Usa la plantilla ---
     * Muestra la página para gestionar médicos (Crear y Leer)
     */
    public function manageMedicos() {
        $error = null;
        $success = null;
        
        // --- Mensajes de éxito/error de otras acciones (redirección) ---
        if (isset($_GET['success'])) {
            $successMap = [
                'medico_actualizado' => 'Médico actualizado exitosamente.',
                'medico_desactivado' => 'Médico desactivado exitosamente.',
                'medico_activado' => 'Médico activado exitosamente.'
            ];
            $success = $successMap[$_GET['success']] ?? 'Operación exitosa.';
        }
        if (isset($_GET['error'])) {
             $errorMap = [
                'no_encontrado' => 'Error: El médico que intenta editar no fue encontrado.',
                'actualizar_estado_fallo' => 'Error al actualizar el estado del médico.',
                'correo_existe' => 'Error: El correo electrónico ya está en uso por otro usuario.'
             ];
             $error = $errorMap[$_GET['error']] ?? 'No se pudo completar la operación.';
        }

        // Lógica para registrar un nuevo médico (Formulario de CREAR)
        if (isset($_POST["registrarMedico"])) {
            $nombre = trim($_POST["nombre"]);
            $apellidoPaterno = trim($_POST["apellidoPaterno"]);
            $apellidoMaterno = trim($_POST["apellidoMaterno"]);
            $correo = trim($_POST["correo"]);
            $pass = trim($_POST["pass"]);
            $especialidad = trim($_POST["especialidad"]);
            $cedula = trim($_POST["cedulaProfesional"]);

            // Usamos el AuthModel para la validación cruzada
            if ($this->authModel->verificarCorreoExistente($correo)) {
                $error = "El correo electrónico ya está registrado.";
            } else {
                $pass_hash = password_hash($pass, PASSWORD_BCRYPT);
                // Usamos el AdminModel para registrar
                $exito = $this->model->registrarMedico($nombre, $apellidoPaterno, $apellidoMaterno, $correo, $pass_hash, $especialidad, $cedula);
                if ($exito) {
                    $success = "Médico registrado exitosamente.";
                } else {
                    $error = "Error al registrar al médico.";
                }
            }
        }
        
        // Obtener la lista de TODOS los médicos (Leer)
        $listaMedicos = $this->model->getMedicosParaAdmin();
        
        // --- Cargar la Plantilla ---
        $pageTitle = "Gestionar Médicos";
        $activePage = 'medicos';
        // Esta es la vista que se "inyectará"
        $viewToLoad = 'app/views/admin/manage_medicos.php'; // <--- Crearemos esta vista
        
        include_once 'app/views/admin/layout_admin.php';
    }
    
    /**
     * --- ACTUALIZADO: Usa la plantilla ---
     * Muestra el formulario para editar un médico existente
     */
    public function showEditarMedico() {
        if (!isset($_GET['idMedico'])) {
            header("Location: index.php?action=manageMedicos");
            exit();
        }
        
        $idMedico = (int)$_GET['idMedico'];
        
        $datosMedico = $this->model->getMedicoEspecifico($idMedico);
        
        if (!$datosMedico) {
            header("Location: index.php?action=manageMedicos&error=no_encontrado");
            exit();
        }
        
        // --- Cargar la Plantilla ---
        $pageTitle = "Editar Médico";
        $activePage = 'medicos'; // Sigue siendo parte de "Gestionar Médicos"
        // Esta es la vista que se "inyectará"
        $viewToLoad = 'app/views/admin/view_editar_medico.php'; // <--- Crearemos esta vista
        
        include_once 'app/views/admin/layout_admin.php'; 
    }
    
    /**
     * Procesa el formulario de actualización de un médico
     */
    public function updateMedico() {
        if (isset($_POST["actualizarMedico"])) {
            $idMedico = (int)$_POST['idMedico'];
            $nombre = trim($_POST['nombre']);
            $apellidoPaterno = trim($_POST['apellidoPaterno']);
            $apellidoMaterno = trim($_POST['apellidoMaterno']);
            $correo = trim($_POST['correo']);
            $especialidad = trim($_POST['especialidad']);
            $cedula = trim($_POST['cedulaProfesional']);
            $estado = (int)$_POST['estado']; // 1 o 0
            $password = trim($_POST['pass']);
            
            // Validar que el nuevo correo no exista (si es diferente al actual)
            $datosActuales = $this->model->getMedicoEspecifico($idMedico);
            
            if ($correo != $datosActuales['correo'] && $this->authModel->verificarCorreoExistente($correo)) {
                 header("Location: index.php?action=showEditarMedico&idMedico=$idMedico&error=correo_existe");
                 exit();
            }

            // Llamar al modelo para actualizar
            $exito = $this->model->updateDatosMedico($idMedico, $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $password);

            if ($exito) {
                header("Location: index.php?action=manageMedicos&success=medico_actualizado");
            } else {
                header("Location: index.php?action=showEditarMedico&idMedico=$idMedico&error=true");
            }
            exit();
        } else {
            header("Location: index.php?action=manageMedicos");
            exit();
        }
    }
    
    /**
     * Procesa la (des)activación de un médico
     */
    public function desactivarMedico() {
        if (isset($_GET['idMedico']) && isset($_GET['estado'])) {
            $idMedico = (int)$_GET['idMedico'];
            $nuevoEstado = (int)$_GET['estado']; // 0 o 1
            
            $exito = $this->model->actualizarEstadoMedico($idMedico, $nuevoEstado);

            if ($exito) {
                $mensaje = ($nuevoEstado == 0) ? 'medico_desactivado' : 'medico_activado';
                header("Location: index.php?action=manageMedicos&success=$mensaje");
            } else {
                header("Location: index.php?action=manageMedicos&error=actualizar_estado_fallo");
            }
            exit();
        } else {
            header("Location: index.php?action=manageMedicos");
            exit();
        }
    }

    // --- ACCIONES DE ADMINISTRADOR (CRUD Pacientes) ---

    /**
     * --- ACTUALIZADO: Usa la plantilla ---
     * Muestra la página para gestionar pacientes
     */
    public function managePacientes() {
        $error = null;
        $success = null;
        
        if (isset($_GET['success'])) {
            $successMap = [
                'paciente_actualizado' => 'Paciente actualizado exitosamente.',
                'paciente_desactivado' => 'Paciente desactivado exitosamente.',
                'paciente_activado' => 'Paciente activado exitosamente.'
            ];
            $success = $successMap[$_GET['success']] ?? 'Operación exitosa.';
        }
        if (isset($_GET['error'])) {
             $errorMap = [
                'no_encontrado' => 'Error: El paciente no fue encontrado.',
                'actualizar_estado_fallo' => 'Error al actualizar el estado del paciente.',
                'correo_existe' => 'Error: El correo electrónico ya está en uso por otro usuario.'
             ];
             $error = $errorMap[$_GET['error']] ?? 'No se pudo completar la operación.';
        }

        $listaPacientes = $this->model->getPacientesParaAdmin();
        
        // --- Cargar la Plantilla ---
        $pageTitle = "Gestionar Pacientes";
        $activePage = 'pacientes';
        // Esta es la vista que se "inyectará"
        $viewToLoad = 'app/views/admin/manage_pacientes.php'; // <--- Crearemos esta vista
        
        include_once 'app/views/admin/layout_admin.php';
    }

    /**
     * --- ACTUALIZADO: Usa la plantilla ---
     * Muestra el formulario para editar un paciente
     */
    public function showEditarPaciente() {
        if (!isset($_GET['idPaciente'])) {
            header("Location: index.php?action=managePacientes");
            exit();
        }
        
        $idPaciente = (int)$_GET['idPaciente'];
        
        $datosPaciente = $this->model->getPacienteEspecifico($idPaciente);
        
        if (!$datosPaciente) {
            header("Location: index.php?action=managePacientes&error=no_encontrado");
            exit();
        }
        
        // --- Cargar la Plantilla ---
        $pageTitle = "Editar Paciente";
        $activePage = 'pacientes'; // Sigue siendo parte de "Gestionar Pacientes"
        // Esta es la vista que se "inyectará"
        $viewToLoad = 'app/views/admin/view_editar_paciente.php'; // <--- Crearemos esta vista
        
        include_once 'app/views/admin/layout_admin.php'; 
    }
    
    /**
     * Procesa el formulario de actualización de un paciente
     */
    public function updatePaciente() {
        if (isset($_POST["actualizarPaciente"])) {
            $idPaciente = (int)$_POST['idPaciente'];
            
            $nombre = trim($_POST['nombre']);
            $apellidoPaterno = trim($_POST['apellidoPaterno']);
            $apellidoMaterno = trim($_POST['apellidoMaterno']);
            $correo = trim($_POST['correo']);
            $telefono = trim($_POST['telefono']);
            $diagnostico = trim($_POST['diagnostico']);
            $estado = (int)$_POST['estado']; // 1 o 0
            $password = trim($_POST['pass']);
            
            $datosActuales = $this->model->getPacienteEspecifico($idPaciente);
            
            if ($correo != $datosActuales['correo'] && $this->authModel->verificarCorreoExistente($correo)) {
                 header("Location: index.php?action=showEditarPaciente&idPaciente=$idPaciente&error=correo_existe");
                 exit();
            }

            $exito = $this->model->adminUpdateDatosPaciente($idPaciente, $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $password);

            if ($exito) {
                header("Location: index.php?action=managePacientes&success=paciente_actualizado");
            } else {
                header("Location: index.php?action=showEditarPaciente&idPaciente=$idPaciente&error=true");
            }
            exit();
        } else {
            header("Location: index.php?action=managePacientes");
            exit();
        }
    }
    
    /**
     * Procesa la (des)activación de un paciente
     */
    public function desactivarPaciente() {
        if (isset($_GET['idPaciente']) && isset($_GET['estado'])) {
            $idPaciente = (int)$_GET['idPaciente'];
            $nuevoEstado = (int)$_GET['estado']; // 0 o 1
            
            $exito = $this->model->actualizarEstadoPaciente($idPaciente, $nuevoEstado);

            if ($exito) {
                $mensaje = ($nuevoEstado == 0) ? 'paciente_desactivado' : 'paciente_activado';
                header("Location: index.php?action=managePacientes&success=$mensaje");
            } else {
                header("Location: index.php?action=managePacientes&error=actualizar_estado_fallo");
            }
            exit();
        } else {
            header("Location: index.php?action=managePacientes");
            exit();
        }
    }
}
?>

