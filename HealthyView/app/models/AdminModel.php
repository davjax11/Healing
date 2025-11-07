<?php
// app/models/AdminModel.php

class AdminModel {
    private $connection;

    // Constructor: recibe la conexión
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // --- FUNCIONES CRUD DE MÉDICOS (ADMIN) ---

    /**
     * Registra un nuevo MEDICO en la base de datos (para el Admin)
     */
    public function registrarMedico($nombre, $apellidoPaterno, $apellidoMaterno, $correo, $pass_hash, $especialidad, $cedula) {
        $sql = "INSERT INTO medico (nombre, apellidoPaterno, apellidoMaterno, correo, passwordHash, especialidad, cedulaProfesional) VALUES (?, ?, ?, ?, ?, ?, ?)";

        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("sssssss", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $pass_hash, $especialidad, $cedula);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * --- SOLUCIÓN A TU PROBLEMA ---
     * Obtiene TODOS los médicos (activos e inactivos) para el panel de Admin.
     * Esta función SÍ incluye 'correo' y 'estado'.
     */
    public function getMedicosParaAdmin() {
        $sql = "SELECT idMedico, nombre, apellidoPaterno, especialidad, cedulaProfesional, correo, estado 
                FROM medico";
        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Obtiene los datos de un médico específico para editarlo.
     */
    public function getMedicoEspecifico($idMedico) {
        $sql = "SELECT idMedico, nombre, apellidoPaterno, apellidoMaterno, correo, 
                       especialidad, cedulaProfesional, estado 
                FROM medico 
                WHERE idMedico = ? 
                LIMIT 1";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idMedico);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }
    
    /**
     * Actualiza los datos de un médico específico.
     */
    public function updateDatosMedico($idMedico, $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $password) {
        
        try {
            // Si el campo de contraseña no está vacío, actualizamos el hash
            if (!empty($password)) {
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE medico SET 
                            nombre = ?, 
                            apellidoPaterno = ?, 
                            apellidoMaterno = ?, 
                            correo = ?, 
                            especialidad = ?, 
                            cedulaProfesional = ?, 
                            estado = ?,
                            passwordHash = ? 
                        WHERE idMedico = ?";
                $statement = $this->connection->prepare($sql);
                $statement->bind_param("ssssssisi", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $pass_hash, $idMedico);
            } else {
                // Si la contraseña está vacía, no la actualizamos
                $sql = "UPDATE medico SET 
                            nombre = ?, 
                            apellidoPaterno = ?, 
                            apellidoMaterno = ?, 
                            correo = ?, 
                            especialidad = ?, 
                            cedulaProfesional = ?, 
                            estado = ?
                        WHERE idMedico = ?";
                $statement = $this->connection->prepare($sql);
                $statement->bind_param("ssssssii", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $especialidad, $cedula, $estado, $idMedico);
            }
            
            $exito = $statement->execute();
            $statement->close();
            return $exito;
            
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }
    
    /**
     * Cambia el estado de un médico (Activo/Inactivo).
     */
    public function actualizarEstadoMedico($idMedico, $nuevoEstado) {
        $estadoValidado = ($nuevoEstado == 1) ? 1 : 0;
        $sql = "UPDATE medico SET estado = ? WHERE idMedico = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ii", $estadoValidado, $idMedico);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }


    // --- FUNCIONES CRUD DE PACIENTES (ADMIN) ---

    /**
     * Obtiene TODOS los pacientes (para el panel de Admin)
     */
    public function getPacientesParaAdmin() {
        $sql = "SELECT idPaciente, nombre, apellidoPaterno, correo, telefono, estado 
                FROM paciente";
        $result = $this->connection->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Obtiene los datos de un paciente específico para editarlo (versión Admin)
     */
    public function getPacienteEspecifico($idPaciente) {
        // Nota: Esta es una versión de "getDatosPaciente" para el Admin
        // No trae campos sensibles como peso/estatura, pero sí trae 'estado'
        $sql = "SELECT idPaciente, nombre, apellidoPaterno, apellidoMaterno, correo, 
                       telefono, diagnostico, estado 
                FROM paciente 
                WHERE idPaciente = ? 
                LIMIT 1";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idPaciente);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }

    /**
     * Actualiza los datos de un paciente (versión Admin)
     */
    public function adminUpdateDatosPaciente($idPaciente, $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $password) {
        
        try {
            if (!empty($password)) {
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE paciente SET 
                            nombre = ?, apellidoPaterno = ?, apellidoMaterno = ?, 
                            correo = ?, telefono = ?, diagnostico = ?, 
                            estado = ?, passwordHash = ? 
                        WHERE idPaciente = ?";
                $statement = $this->connection->prepare($sql);
                $statement->bind_param("ssssssisi", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $pass_hash, $idPaciente);
            } else {
                $sql = "UPDATE paciente SET 
                            nombre = ?, apellidoPaterno = ?, apellidoMaterno = ?, 
                            correo = ?, telefono = ?, diagnostico = ?, estado = ? 
                        WHERE idPaciente = ?";
                $statement = $this->connection->prepare($sql);
                $statement->bind_param("ssssssii", $nombre, $apellidoPaterno, $apellidoMaterno, $correo, $telefono, $diagnostico, $estado, $idPaciente);
            }
            
            $exito = $statement->execute();
            $statement->close();
            return $exito;
            
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Cambia el estado de un paciente (Activo/Inactivo).
     */
    public function actualizarEstadoPaciente($idPaciente, $nuevoEstado) {
        $estadoValidado = ($nuevoEstado == 1) ? 1 : 0;
        $sql = "UPDATE paciente SET estado = ? WHERE idPaciente = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ii", $estadoValidado, $idPaciente);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }
}
?>

