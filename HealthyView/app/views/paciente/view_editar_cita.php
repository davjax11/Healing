<?php
/**
 * Vista para "Editar Cita Programada" del Paciente.
 * Esta vista es "inyectada" por layout_paciente.php
 *
 * Variables disponibles:
 * $listaMedicos (array): Lista de médicos activos.
 * $datosCita (array): Datos de la cita que se está editando.
 * $activePage (string): 'citas'.
 */

// Mensajes de éxito o error (vienen por GET en la URL)
$errorMessage = $_GET['error'] ?? null;
$errorMap = [
    'fecha_pasada' => 'Error: No puedes programar una cita en una fecha u hora pasada.',
    'cita_duplicada' => 'Error: Ya tienes una cita programada en un horario demasiado cercano a este.',
    'medico_ocupado' => 'Error: El médico seleccionado ya tiene una cita en ese horario. Por favor, elige otra hora.',
    'hora_vacia' => 'Error: Debes seleccionar un horario disponible.',
    'error_actualizar' => 'Error: No se pudo actualizar la cita. Inténtalo de nuevo.'
];

// Pre-procesar los datos de la cita para rellenar el formulario
// Extraer la fecha y la hora del timestamp 'fechaHora'
$fechaCitaOriginal = date('Y-m-d', strtotime($datosCita['fechaHora']));
$horaCitaOriginal = date('H:i:s', strtotime($datosCita['fechaHora'])); // Formato HH:MM:SS
?>

<!-- Encabezado del contenido -->
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Editar Cita Programada</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php?action=verCitas" class="btn btn-sm btn-outline-secondary d-flex align-items-center">
            <i class="bi bi-arrow-left me-1"></i>
            Volver a Mis Citas
        </a>
    </div>
</div>

<!-- Formulario de "Editar Cita" -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-md-5">

        <!-- Mensajes de Alerta -->
        <?php if ($errorMessage && isset($errorMap[$errorMessage])): ?>
            <div class="alert alert-danger">
                <?php echo $errorMap[$errorMessage]; ?>
            </div>
        <?php endif; ?>
        
        <!-- Formulario que envía a la acción 'updateCita' -->
        <form action="index.php?action=updateCita" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas guardar los cambios en esta cita?');">
            
            <!-- ID de la cita (oculto) -->
            <input type="hidden" name="idCita" value="<?php echo $datosCita['idCita']; ?>">
            
            <div class="row">
                <!-- 1. Seleccionar Médico -->
                <div class="col-md-6 mb-3">
                    <label for="idMedico" class="form-label">Médico:</label>
                    <select class="form-select" id="idMedico" name="idMedico" required>
                        <option value="" disabled>-- Selecciona un médico --</option>
                        <?php foreach ($listaMedicos as $medico): ?>
                            <option value="<?php echo $medico['idMedico']; ?>" <?php echo ($medico['idMedico'] == $datosCita['idMedico']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellidoPaterno'] . ' (' . $medico['especialidad'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- 2. Seleccionar Fecha -->
                <div class="col-md-6 mb-3">
                    <label for="fecha" class="form-label">Fecha de la Cita:</label>
                    <?php
                        $hoy = date('Y-m-d');
                    ?>
                    <input type="date" class="form-control" id="fecha" name="fecha" min="<?php echo $hoy; ?>" value="<?php echo $fechaCitaOriginal; ?>" required>
                </div>
            </div>

            <!-- 3. Seleccionar Hora (Dinámico) -->
            <div class="mb-3">
                <label for="hora" class="form-label">Hora Disponible:</label>
                <select class="form-select" id="hora" name="hora" required>
                    <option value="" selected>-- Cargando horarios... --</option>
                    <!-- Las horas se generarán aquí por JavaScript -->
                </select>
                <div id="loadingSpinner" class="spinner-border spinner-border-sm text-primary mt-2 d-none" role="status">
                    <span class="visually-hidden">Buscando horarios...</span>
                </div>
            </div>

            <!-- 4. Motivo -->
            <div class="mb-3">
                <label for="motivo" class="form-label">Motivo de la Cita:</label>
                <textarea class="form-control" id="motivo" name="motivo" rows="3" placeholder="Ej: Consulta de seguimiento, Revisión de dieta..." required><?php echo htmlspecialchars($datosCita['motivo']); ?></textarea>
            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-primary btn-lg" name="actualizarCita">Guardar Cambios</button>
            </div>

        </form>
    </div>
</div>

<!-- 
    Script de AJAX para cargar horarios
    (Modificado para manejar la edición)
-->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        const idMedicoSelect = document.getElementById('idMedico');
        const fechaInput = document.getElementById('fecha');
        const horaSelect = document.getElementById('hora');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        // --- DATOS DE LA CITA ORIGINAL (para pre-seleccionar) ---
        const originalHora = '<?php echo $horaCitaOriginal; ?>';
        const originalFecha = '<?php echo $fechaCitaOriginal; ?>';
        const originalIdMedico = '<?php echo $datosCita['idMedico']; ?>';

        // Escuchar cambios en CUALQUIERA de los dos campos (médico o fecha)
        idMedicoSelect.addEventListener('change', actualizarHorariosDisponibles);
        fechaInput.addEventListener('input', actualizarHorariosDisponibles);

        // --- Función para cargar los horarios ---
        async function actualizarHorariosDisponibles() {
            const idMedico = idMedicoSelect.value;
            const fecha = fechaInput.value;

            // Limpiar el select de hora y mostrar 'cargando'
            horaSelect.innerHTML = '<option value="">Buscando horarios...</option>';
            horaSelect.disabled = true;

            if (!idMedico || !fecha) {
                horaSelect.innerHTML = '<option value="">-- Primero selecciona un médico y una fecha --</option>';
                return;
            }

            loadingSpinner.classList.remove('d-none'); // Mostrar spinner

            try {
                // 1. Llamar a nuestra API en AuthController
                const response = await fetch(`index.php?action=getHorariosDisponibles&idMedico=${idMedico}&fecha=${fecha}`);
                if (!response.ok) throw new Error('Error en la respuesta de la red');
                
                const horasOcupadas = await response.json();
                if (horasOcupadas.error) throw new Error(horasOcupadas.error);

                // 2. Limpiar y preparar el select
                horaSelect.innerHTML = '';
                
                // 3. Generar los intervalos (9:00 AM a 8:30 PM)
                const horaInicio = 9;
                const horaFin = 20; // 8 PM (el último slot es 20:30)
                const fechaSeleccionada = new Date(fecha + 'T00:00:00');
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                
                let hayHorariosDisponibles = false;
                let opcionSeleccionada = false;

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

                        // 6. LÓGICA DE EDICIÓN:
                        // Si la hora es la original de la cita, NO la deshabilites
                        // y márcala como seleccionada (solo si la fecha y médico coinciden)
                        const esSlotOriginal = (timeString === originalHora && fecha === originalFecha && idMedico === originalIdMedico);
                        
                        if (esSlotOriginal) {
                            isDisabled = false; // Asegurar que el slot original nunca esté deshabilitado
                        }

                        // Crear la opción
                        const option = document.createElement('option');
                        option.value = timeString;
                        option.textContent = displayTime;
                        
                        if (isDisabled) {
                            option.disabled = true;
                            option.textContent += ' (Ocupado)';
                        } else {
                            hayHorariosDisponibles = true;
                        }
                        
                        if (esSlotOriginal) {
                            option.selected = true; // Pre-seleccionar la hora original
                            opcionSeleccionada = true;
                        }
                        
                        horaSelect.appendChild(option);
                    }
                }
                
                if (!hayHorariosDisponibles && !opcionSeleccionada) {
                     horaSelect.innerHTML = '<option value="" disabled>-- No hay horarios disponibles para este día --</option>';
                } else if (!opcionSeleccionada) {
                    // Si hay horarios pero ninguno es el original (ej. cambió la fecha), poner el placeholder
                    const placeholder = document.createElement('option');
                    placeholder.value = "";
                    placeholder.textContent = "-- Selecciona un horario --";
                    placeholder.selected = true;
                    horaSelect.prepend(placeholder);
                }

            } catch (error) {
                console.error('Error al cargar horarios:', error);
                horaSelect.innerHTML = '<option value="">Error al cargar horarios</option>';
            } finally {
                loadingSpinner.classList.add('d-none'); // Ocultar spinner
                horaSelect.disabled = false; // Habilitar el select
            }
        }
        
        // --- Cargar los horarios al iniciar la página ---
        actualizarHorariosDisponibles();
    });
</script>

