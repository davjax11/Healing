<?php
// Cargar el modelo de Paciente (que crearemos en el siguiente paso)
include_once "app/models/PacienteModel.php";

class PacienteController {
    private $model;
    private $connection;

    // Constructor: recibe la conexión y crea un PacienteModel
    public function __construct($connection) {
        $this->connection = $connection;
        $this->model = new PacienteModel($connection); // Usa el nuevo PacienteModel
    }

    // --- ACCIONES DE PACIENTE (PRIVADAS) ---

    /**
     * Muestra el dashboard principal del paciente (la sección "Inicio")
     */
    public function dashboard() {
        // (El index.php ya validó la sesión)
        
        // --- Lógica del Paciente ---
        // (Aquí iría la lógica para cargar datos del dashboard, ej: peso, metas)
        
        // Definir la página activa y la vista a cargar
        $activePage = 'inicio';
        $viewToLoad = 'app/views/paciente/view_paciente_inicio.php';
        
        // Cargar la plantilla principal del paciente
        include_once 'app/views/paciente/layout_paciente.php';
    }

    /**
     * Muestra la página de citas del paciente
     */
    public function verCitas() {
        $idPaciente = $_SESSION['usuario_id'];
        $listaCitas = $this->model->getCitasPaciente($idPaciente);
        
        // Definir la página activa y la vista a cargar
        $activePage = 'citas';
        $viewToLoad = 'app/views/paciente/view_citas.php';

        // Cargar la plantilla principal del paciente
        include_once 'app/views/paciente/layout_paciente.php';
    }

    // Marcador de posición para Actividades
    public function verActividades() {
        $activePage = 'actividades';
        $viewToLoad = 'app/views/paciente/view_paciente_placeholder.php'; // Vista genérica
        $tituloVista = "Actividades de Salud"; // Título para la vista
        include_once 'app/views/paciente/layout_paciente.php';
    }
    
    // Marcador de posición para Seguimientos
    public function verSeguimientos() {
        $activePage = 'seguimientos';
        $viewToLoad = 'app/views/paciente/view_paciente_placeholder.php'; // Vista genérica
        $tituloVista = "Seguimientos"; // Título para la vista
        include_once 'app/views/paciente/layout_paciente.php';
    }
    
    // Marcador de posición para Recetas
    public function verRecetas() {
        $activePage = 'recetas';
        $viewToLoad = 'app/views/paciente/view_paciente_placeholder.php'; // Vista genérica
        $tituloVista = "Recetas"; // Título para la vista
        include_once 'app/views/paciente/layout_paciente.php';
    }
    
    // --- ACCIONES DE PERFIL (PACIENTE) ---

    /**
     * Muestra la página de "Mi Perfil" con los datos actuales del paciente.
     */
    public function showProfile() {
        $idPaciente = $_SESSION['usuario_id'];
        
        // 1. Obtener los datos actuales del paciente desde el modelo
        $datosPaciente = $this->model->getDatosPaciente($idPaciente);
        
        if (!$datosPaciente) {
            $this->dashboard(); // O mostrar un error
            return;
        }

        // 2. Cargar la nueva vista de perfil
        $activePage = 'perfil'; // 'perfil' no está en la sidebar, no se resaltará nada
        $viewToLoad = 'app/views/paciente/view_perfil.php';

        // Cargar la plantilla principal del paciente
        include_once 'app/views/paciente/layout_paciente.php';
    }

    /**
     * Procesa la actualización de los datos del perfil del paciente.
     */
    public function updateProfile() {
        if (isset($_POST["actualizar"])) {
            $idPaciente = $_SESSION['usuario_id'];
            
            // 1. Recoger todos los datos del formulario
            $nombre = trim($_POST['nombre']);
            $apellidoPaterno = trim($_POST['apellidoPaterno']);
            $apellidoMaterno = trim($_POST['apellidoMaterno']);
            $telefono = trim($_POST['telefono']);
            $diagnostico = trim($_POST['diagnostico']);
            $fechaNacimiento = $_POST['fechaNacimiento'];
            $genero = $_POST['genero'];
            $correo = trim($_POST['correo']);

            // Validar que el nuevo correo no exista (si es diferente al actual)
            $datosActuales = $this->model->getDatosPaciente($idPaciente);
            
            // Re-incluir AuthModel solo para esta validación cruzada
            include_once "app/models/AuthModel.php";
            $authModel = new AuthModel($this->connection);
            
            if ($correo != $datosActuales['correo'] && $authModel->verificarCorreoExistente($correo)) {
                 header("Location: index.php?action=showProfile&error=correo_existe");
                 exit();
            }

            // 2. Llamar a la función en el modelo para actualizar
            $exito = $this->model->updateDatosPaciente($idPaciente, $nombre, $apellidoPaterno, $apellidoMaterno, $telefono, $diagnostico, $fechaNacimiento, $genero, $correo);

            // 3. Redirigir de vuelta al perfil con un mensaje
            if ($exito) {
                // Actualizar el nombre en la sesión por si cambió
                $_SESSION['usuario_nombre'] = $nombre . ' ' . $apellidoPaterno;
                header("Location: index.php?action=showProfile&success=true");
            } else {
                header("Location: index.php?action=showProfile&error=true");
            }
            exit();

        } else {
            // Si se accede sin POST, redirigir al perfil
            header("Location: index.php?action=showProfile");
            exit();
        }
    } 

    // --- ACCIONES PARA CREAR CITA (PACIENTE) ---

    /**
     * Muestra el formulario para crear una nueva cita.
     */
    public function showCrearCita() {
        // 1. Obtener la lista de médicos ACTIVOS para el <select>
        $listaMedicos = $this->model->getMedicosActivos(); // <--- USA LA NUEVA FUNCIÓN

        // 2. Cargar la vista del formulario
        $activePage = 'citas'; // Resaltar 'Citas' en la sidebar
        $viewToLoad = 'app/views/paciente/view_crear_cita.php'; // Vista nueva
        
        // Cargar la plantilla principal del paciente
        include_once 'app/views/paciente/layout_paciente.php';
    }

    /**
     * Procesa el formulario de creación de cita.
     */
    public function crearCita() {
        if (isset($_POST["programarCita"])) {
            $idPaciente = $_SESSION['usuario_id'];
            $idMedico = (int)$_POST['idMedico'];
            $motivo = trim($_POST['motivo']);
            $fecha = $_POST['fecha'];
            $hora = $_POST['hora'];
            
            if (empty($hora)) {
                header("Location: index.php?action=showCrearCita&error=hora_vacia");
                exit();
            }
            
            $fechaHora = $fecha . ' ' . $hora;

            // VALIDACIÓN 1: Fecha pasada
            $timestampCita = strtotime($fechaHora);
            $timestampActual = time();
            if ($timestampCita < $timestampActual) {
                header("Location: index.php?action=showCrearCita&error=fecha_pasada");
                exit();
            }

            // VALIDACIÓN 2: Cita duplicada (choque de horario PACIENTE)
            if ($this->model->verificarCitaDuplicada($idPaciente, $fechaHora)) {
                header("Location: index.php?action=showCrearCita&error=cita_duplicada");
                exit();
            }
            
            // VALIDACIÓN 3: Conflicto de horario del MÉDICO
            $horasOcupadasMedico = $this->model->getHorasOcupadasPorMedicoYFecha($idMedico, $fecha);
            if (in_array($hora, $horasOcupadasMedico)) {
                header("Location: index.php?action=showCrearCita&error=medico_ocupado");
                exit();
            }

            // Si pasa las validaciones, crear la cita
            $exito = $this->model->crearCitaPaciente($idPaciente, $idMedico, $fechaHora, $motivo);

            if ($exito) {
                header("Location: index.php?action=verCitas&success=cita_creada");
            } else {
                header("Location: index.php?action=showCrearCita&error=error_guardar");
            }
            exit();
        } else {
            header("Location: index.php?action=showCrearCita");
            exit();
        }
    }
    
    // --- ACCIONES PARA EDITAR/CANCELAR CITA (PACIENTE) ---
    
    /**
     * Procesa la cancelación de una cita
     */
    public function cancelarCita() {
        if (isset($_GET['idCita'])) {
            $idCita = (int)$_GET['idCita'];
            $idPaciente = $_SESSION['usuario_id'];
            
            $exito = $this->model->actualizarEstadoCita($idCita, $idPaciente, 'Cancelada');

            if ($exito) {
                header("Location: index.php?action=verCitas&success=cita_cancelada");
            } else {
                header("Location: index.php?action=verCitas&error=cancelar_fallo");
            }
            exit();
        } else {
            header("Location: index.php?action=verCitas");
            exit();
        }
    }
    
    /**
     * Muestra el formulario para editar una cita existente
     */
    public function showEditarCita() {
        if (!isset($_GET['idCita'])) {
            header("Location: index.php?action=verCitas");
            exit();
        }
        
        $idCita = (int)$_GET['idCita'];
        $idPaciente = $_SESSION['usuario_id'];
        
        // 1. Obtener los datos de la cita
        $datosCita = $this->model->getCitaEspecifica($idCita, $idPaciente);
        
        if (!$datosCita) {
            header("Location: index.php?action=verCitas&error=no_encontrada");
            exit();
        }
        
        // 2. Obtener la lista de médicos ACTIVOS
        $listaMedicos = $this->model->getMedicosActivos(); // <--- USA LA NUEVA FUNCIÓN
        
        // 3. Cargar la vista
        $activePage = 'citas';
        $viewToLoad = 'app/views/paciente/view_editar_cita.php';
        include_once 'app/views/paciente/layout_paciente.php';
    }
    
    /**
     * Procesa el formulario de actualización de cita
     */
    public function updateCita() {
        if (isset($_POST["actualizarCita"])) {
            $idCita = (int)$_POST['idCita'];
            $idPaciente = $_SESSION['usuario_id'];
            $idMedico = (int)$_POST['idMedico'];
            $motivo = trim($_POST['motivo']);
            $fecha = $_POST['fecha'];
            $hora = $_POST['hora'];
            
            if (empty($hora)) {
                header("Location: index.php?action=showEditarCita&idCita=$idCita&error=hora_vacia");
                exit();
            }
            
            $fechaHora = $fecha . ' ' . $hora;

            // VALIDACIÓN 1: Fecha pasada
            $timestampCita = strtotime($fechaHora);
            $timestampActual = time();
            if ($timestampCita < $timestampActual) {
                header("Location: index.php?action=showEditarCita&idCita=$idCita&error=fecha_pasada");
                exit();
            }

            // VALIDACIÓN 2: Cita duplicada (choque de horario PACIENTE)
            if ($this->model->verificarCitaDuplicada($idPaciente, $fechaHora, $idCita)) {
                header("Location: index.php?action=showEditarCita&idCita=$idCita&error=cita_duplicada");
                exit();
            }
            
            // VALIDACIÓN 3: Conflicto de horario del MÉDICO
            $horasOcupadasMedico = $this->model->getHorasOcupadasPorMedicoYFecha($idMedico, $fecha);
            $datosCitaOriginal = $this->model->getCitaEspecifica($idCita, $idPaciente);
            $horaOriginal = date('H:i:s', strtotime($datosCitaOriginal['fechaHora']));
            
            if (in_array($hora, $horasOcupadasMedico) && $hora != $horaOriginal) {
                header("Location: index.php?action=showEditarCita&idCita=$idCita&error=medico_ocupado");
                exit();
            }

            // Si pasa las validaciones, actualizar
            $exito = $this->model->updateCitaPaciente($idCita, $idPaciente, $idMedico, $fechaHora, $motivo);

            if ($exito) {
                header("Location: index.php?action=verCitas&success=cita_editada");
            } else {
                header("Location: index.php?action=showEditarCita&idCita=$idCita&error=error_actualizar");
            }
            exit();
        } else {
            header("Location: index.php?action=verCitas");
            exit();
        }
    }
    
    /**
     * --- API Endpoint para AJAX ---
     * Devuelve las horas ocupadas para un médico en una fecha
     */
    public function getHorariosDisponibles() {
        if (isset($_GET['idMedico']) && isset($_GET['fecha'])) {
            $idMedico = (int)$_GET['idMedico'];
            $fecha = $_GET['fecha'];
            
            // Obtener las horas ocupadas desde el modelo
            $horasOcupadas = $this->model->getHorasOcupadasPorMedicoYFecha($idMedico, $fecha);
            
            // Devolver las horas ocupadas como JSON
            header('Content-Type: application/json');
            echo json_encode($horasOcupadas);
            exit();
        }
        
        // Devolver JSON vacío si no hay parámetros
        header('Content-Type: application/json');
        echo json_encode([]);
        exit();
    }
}
?>

