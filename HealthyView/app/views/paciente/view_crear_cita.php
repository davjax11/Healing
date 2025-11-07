<?php
/**
 * Vista para "Programar Nueva Cita" del Paciente.
 * Esta vista es "inyectada" por layout_paciente.php
 *
 * Variables disponibles:
 * $listaMedicos (array): Lista de médicos activos.
 * $activePage (string): 'citas'.
 */

// Mensajes de éxito o error (vienen por GET en la URL)
$errorMessage = $_GET['error'] ?? null;
$errorMap = [
    'fecha_pasada' => 'Error: No puedes programar una cita en una fecha u hora pasada.',
    'cita_duplicada' => 'Error: Ya tienes una cita programada en un horario demasiado cercano a este.',
    'medico_ocupado' => 'Error: El médico seleccionado ya tiene una cita en ese horario. Por favor, elige otra hora.',
    'hora_vacia' => 'Error: Debes seleccionar un horario disponible.',
    'error_guardar' => 'Error: No se pudo programar la cita. Inténtalo de nuevo.'
];
?>

<!-- Encabezado del contenido -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Programar Nueva Cita</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php?action=verCitas" class="btn btn-sm btn-outline-secondary d-flex align-items-center">
            <i class="bi bi-arrow-left me-1"></i>
            Volver a Mis Citas
        </a>
    </div>
</div>

<!-- Formulario de "Programar Cita" -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-md-5">

        <!-- Mensajes de Alerta -->
        <?php if ($errorMessage && isset($errorMap[$errorMessage])): ?>
            <div class="alert alert-danger">
                <?php echo $errorMap[$errorMessage]; ?>
            </div>
        <?php endif; ?>
        
        <!-- Formulario que envía a la acción 'crearCita' -->
        <form action="index.php?action=crearCita" method="POST">
            
            <div class="row">
                <!-- 1. Seleccionar Médico -->
                <div class="col-md-6 mb-3">
                    <label for="idMedico" class="form-label">Médico:</label>
                    <select class="form-select" id="idMedico" name="idMedico" required>
                        <option value="" disabled selected>-- Selecciona un médico --</option>
                        <?php foreach ($listaMedicos as $medico): ?>
                            <option value="<?php echo $medico['idMedico']; ?>">
                                <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellidoPaterno'] . ' (' . $medico['especialidad'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- 2. Seleccionar Fecha -->
                <div class="col-md-6 mb-3">
                    <label for="fecha" class="form-label">Fecha de la Cita:</label>
                    <?php
                        // Obtener la fecha de hoy en formato YYYY-MM-DD para el atributo 'min'
                        $hoy = date('Y-m-d');
                    ?>
                    <input type="date" class="form-control" id="fecha" name="fecha" min="<?php echo $hoy; ?>" required>
                </div>
            </div>

            <!-- 3. Seleccionar Hora (Dinámico) -->
            <div class="mb-3">
                <label for="hora" class="form-label">Hora Disponible:</label>
                <select class="form-select" id="hora" name="hora" required>
                    <option value="" selected>-- Primero selecciona un médico y una fecha --</option>
                    <!-- Las horas se generarán aquí por JavaScript -->
                </select>
                <div id="loadingSpinner" class="spinner-border spinner-border-sm text-primary mt-2 d-none" role="status">
                    <span class="visually-hidden">Buscando horarios...</span>
                </div>
            </div>

            <!-- 4. Motivo -->
            <div class="mb-3">
                <label for="motivo" class="form-label">Motivo de la Cita:</label>
                <textarea class="form-control" id="motivo" name="motivo" rows="3" placeholder="Ej: Consulta de seguimiento, Revisión de dieta..." required></textarea>
            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-primary btn-lg" name="programarCita">Programar Cita</button>
            </div>

        </form>
    </div>
</div>

<!-- 
    NUEVO: Script de AJAX para cargar horarios
    Este script se comunica con la API que creamos en AuthController.php
-->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        const idMedicoSelect = document.getElementById('idMedico');
        const fechaInput = document.getElementById('fecha');
        const horaSelect = document.getElementById('hora');
        const loadingSpinner = document.getElementById('loadingSpinner');

        // Escuchar cambios en CUALQUIERA de los dos campos (médico o fecha)
        idMedicoSelect.addEventListener('change', actualizarHorariosDisponibles);
        fechaInput.addEventListener('input', actualizarHorariosDisponibles);

        async function actualizarHorariosDisponibles() {
            const idMedico = idMedicoSelect.value;
            const fecha = fechaInput.value;

            // Limpiar el select de hora y mostrar 'cargando'
            horaSelect.innerHTML = '<option value="">Buscando horarios...</option>';
            horaSelect.disabled = true;

            // Si no se han seleccionado ambos, no hacer nada
            if (!idMedico || !fecha) {
                horaSelect.innerHTML = '<option value="">-- Primero selecciona un médico y una fecha --</option>';
                return;
            }

            loadingSpinner.classList.remove('d-none'); // Mostrar spinner

            try {
                // 1. Llamar a nuestra API en AuthController
                const response = await fetch(`index.php?action=getHorariosDisponibles&idMedico=${idMedico}&fecha=${fecha}`);
                if (!response.ok) {
                    throw new Error('Error en la respuesta de la red');
                }
                const horasOcupadas = await response.json();
                
                if (horasOcupadas.error) {
                    throw new Error(horasOcupadas.error);
                }

                // 2. Limpiar y preparar el select
                horaSelect.innerHTML = '<option value="" selected>-- Selecciona un horario --</option>';
                
                // 3. Generar los intervalos (9:00 AM a 8:30 PM)
                const horaInicio = 9;
                const horaFin = 20; // 8 PM (el último slot es 20:30)
                const fechaSeleccionada = new Date(fecha + 'T00:00:00'); // Usar T00:00:00 para evitar problemas de zona horaria
                const hoy = new Date();

                // Ajustar 'hoy' a la medianoche para comparar solo fechas
                hoy.setHours(0, 0, 0, 0);
                
                let hayHorariosDisponibles = false;

                for (let h = horaInicio; h <= horaFin; h++) {
                    for (let m = 0; m < 60; m += 30) { // Intervalos de 30 min
                        
                        const horaStr = h.toString().padStart(2, '0');
                        const minStr = m.toString().padStart(2, '0');
                        const timeString = `${horaStr}:${minStr}:00`; // Formato "HH:MM:SS"
                        const displayTime = `${horaStr}:${minStr}`;

                        let isDisabled = false;
                        
                        // 4. Validar si la hora está ocupada
                        if (horasOcupadas.includes(timeString)) {
                            isDisabled = true;
                        }

                        // 5. Validar si la hora ya pasó (solo si la fecha es hoy)
                        if (fechaSeleccionada.getTime() === hoy.getTime()) {
                            const horaActual = new Date().getHours();
                            const minActual = new Date().getMinutes();
                            if (h < horaActual || (h === horaActual && m < minActual)) {
                                isDisabled = true;
                            }
                        }

                        // Crear la opción
                        const option = document.createElement('option');
                        option.value = timeString;
                        option.textContent = displayTime;
                        
                        if (isDisabled) {
                            option.disabled = true;
                            option.textContent += ' (Ocupado)';
                        } else {
                            hayHorariosDisponibles = true; // Encontramos al menos uno
                        }
                        
                        horaSelect.appendChild(option);
                    }
                }
                
                // Si no hay ningún horario, mostrar mensaje
                if (!hayHorariosDisponibles) {
                     horaSelect.innerHTML = '<option value="" disabled>-- No hay horarios disponibles para este día --</option>';
                }

            } catch (error) {
                console.error('Error al cargar horarios:', error);
                horaSelect.innerHTML = '<option value="">Error al cargar horarios</option>';
            } finally {
                loadingSpinner.classList.add('d-none'); // Ocultar spinner
                horaSelect.disabled = false; // Habilitar el select
            }
        }
    });
</script>

