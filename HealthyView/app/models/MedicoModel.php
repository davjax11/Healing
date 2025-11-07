<?php
// app/models/MedicoModel.php

class MedicoModel {
    private $connection;

    // Constructor: recibe la conexión
    public function __construct($connection) {
        $this->connection = $connection;
    }

    /**
     * Obtiene la lista de citas de un médico específico
     * @return array
     */
    public function getCitasMedico($idMedico) {
        $sql = "SELECT
                    c.idCita,
                    c.fechaHora,
                    c.motivo,
                    c.duracionMin,
                    c.estado,
                    CONCAT(p.nombre, ' ', p.apellidoPaterno) as pacienteNombre,
                    p.idPaciente,
                    p.telefono
                FROM cita c
                JOIN paciente p ON c.idPaciente = p.idPaciente
                WHERE c.idMedico = ?
                ORDER BY c.fechaHora ASC";

        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idMedico);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            return [];
        }
    }
    
    /**
     * Obtiene los datos resumidos para el dashboard del médico.
     * @return array
     */
    public function getDashboardData($idMedico) {
        $hoy_inicio = date('Y-m-d 00:00:00');
        $hoy_fin = date('Y-m-d 23:59:59');

        $sql = "SELECT
                    c.idCita,
                    c.fechaHora,
                    c.motivo,
                    c.estado,
                    CONCAT(p.nombre, ' ', p.apellidoPaterno) as pacienteNombre
                FROM cita c
                JOIN paciente p ON c.idPaciente = p.idPaciente
                WHERE c.idMedico = ?
                AND c.fechaHora BETWEEN ? AND ?
                AND c.estado = 'Programada'
                ORDER BY c.fechaHora ASC
                LIMIT 5";

        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("iss", $idMedico, $hoy_inicio, $hoy_fin);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            return [];
        }
    }

    /**
     * Obtiene una lista única de pacientes asociados a un médico
     * @return array
     */
    public function getPacientesDelMedico($idMedico) {
        // Usamos DISTINCT para obtener cada paciente solo una vez
        $sql = "SELECT DISTINCT
                    p.idPaciente,
                    p.nombre,
                    p.apellidoPaterno,
                    p.correo,
                    p.telefono
                FROM paciente p
                JOIN cita c ON p.idPaciente = c.idPaciente
                WHERE c.idMedico = ?
                ORDER BY p.apellidoPaterno ASC, p.nombre ASC";

        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idMedico);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            return [];
        }
    }

    /**
     * Obtiene los datos de perfil de un paciente específico.
     * @return array|null
     */
    public function getDatosPacienteParaMedico($idPaciente) {
        $sql = "SELECT idPaciente, nombre, apellidoPaterno, apellidoMaterno, correo, 
                       fechaNacimiento, genero, telefono, 
                       peso, estatura, diagnostico 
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
     * Obtiene el historial de seguimientos de un paciente.
     * @return array
     */
    public function getHistorialSeguimiento($idPaciente) {
        $sql = "SELECT fechaRegistro, peso, imc, nivelBienestar, observaciones 
                FROM seguimiento 
                WHERE idPaciente = ? 
                ORDER BY fechaRegistro DESC";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idPaciente);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            return [];
        }
    }

    /**
     * Inserta un nuevo registro de seguimiento en el historial del paciente (RFN-11).
     * @return bool
     */
    public function registrarSeguimiento($idPaciente, $idMedico, $peso, $imc, $nivelBienestar, $observaciones) {
        $sql = "INSERT INTO seguimiento (idPaciente, idMedico, peso, imc, nivelBienestar, observaciones) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("iiddss", $idPaciente, $idMedico, $peso, $imc, $nivelBienestar, $observaciones);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Actualiza el peso y estatura en la tabla principal del paciente.
     * @return bool
     */
    public function updatePacientePesoEstatura($idPaciente, $peso, $estatura) {
        $sql = "UPDATE paciente SET 
                    peso = ?, 
                    estatura = ? 
                WHERE idPaciente = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ddi", $peso, $estatura, $idPaciente);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Actualiza el estado de una cita (para el Médico).
     * @return bool
     */
    public function actualizarEstadoCita($idCita, $idMedico, $nuevoEstado) {
        
        if ($nuevoEstado != 'Completada' && $nuevoEstado != 'NoAsistida') {
            return false; 
        }
 
        $sql = "UPDATE cita SET estado = ? WHERE idCita = ? AND idMedico = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("sii", $nuevoEstado, $idCita, $idMedico);
            $exito = $statement->execute();
            $filasAfectadas = $statement->affected_rows;
            $statement->close();
            return ($exito && $filasAfectadas > 0);
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Obtiene el historial de recetas asignadas a un paciente.
     * @return array
     */
    public function getRecetasDelPaciente($idPaciente) {
        $sql = "SELECT idReceta, fechaEmision, resumen, observaciones, estado 
                FROM receta 
                WHERE idPaciente = ? 
                ORDER BY fechaEmision DESC";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idPaciente);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            return [];
        }
    }

    /**
     * Crea un nuevo registro de receta para un paciente.
     * @return bool
     */
    public function crearReceta($idPaciente, $idMedico, $resumen, $observaciones) {
        $sql = "INSERT INTO receta (idPaciente, idMedico, resumen, observaciones) 
                VALUES (?, ?, ?, ?)";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("iiss", $idPaciente, $idMedico, $resumen, $observaciones);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Obtiene los datos de una receta específica.
     * Importante: Valida que la receta pertenezca al médico que la solicita.
     * @return array|null
     */
    public function getRecetaEspecifica($idReceta, $idMedico) {
        $sql = "SELECT r.idReceta, r.resumen, r.observaciones, r.estado, r.idPaciente,
                       CONCAT(p.nombre, ' ', p.apellidoPaterno) as pacienteNombre
                FROM receta r
                JOIN paciente p ON r.idPaciente = p.idPaciente
                WHERE r.idReceta = ? AND r.idMedico = ?
                LIMIT 1";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ii", $idReceta, $idMedico);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            return null;
        }
    }

    /**
     * Obtiene todos los ítems (medicamentos/indicaciones) de una receta.
     * @return array
     */
    public function getItemsDeReceta($idReceta) {
        $sql = "SELECT idItem, nombreMedicamento, dosis, frecuencia, duracion, instrucciones
                FROM recetaItem
                WHERE idReceta = ?
                ORDER BY idItem ASC";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("i", $idReceta);
            $statement->execute();
            $result = $statement->get_result();
            $statement->close();
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (mysqli_sql_exception $e) {
            return [];
        }
    }

    /**
     * Agrega un nuevo ítem (medicamento) a una receta existente.
     * @return bool
     */
    public function agregarItemReceta($idReceta, $nombre, $dosis, $frecuencia, $duracion, $instrucciones) {
        $sql = "INSERT INTO recetaItem (idReceta, nombreMedicamento, dosis, frecuencia, duracion, instrucciones)
                VALUES (?, ?, ?, ?, ?, ?)";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("isssss", $idReceta, $nombre, $dosis, $frecuencia, $duracion, $instrucciones);
            $exito = $statement->execute();
            $statement->close();
            return $exito;
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * --- NUEVA FUNCIÓN ---
     * Elimina un ítem de una receta.
     * Valida que el médico sea el dueño de la receta a la que pertenece el ítem.
     * @return bool
     */
    public function eliminarItemReceta($idItem, $idMedico) {
        $sql = "DELETE ri FROM recetaItem ri
                JOIN receta r ON ri.idReceta = r.idReceta
                WHERE ri.idItem = ? AND r.idMedico = ?";
        
        try {
            $statement = $this->connection->prepare($sql);
            $statement->bind_param("ii", $idItem, $idMedico);
            $exito = $statement->execute();
            $filasAfectadas = $statement->affected_rows;
            $statement->close();
            return ($exito && $filasAfectadas > 0);
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }
}
?>