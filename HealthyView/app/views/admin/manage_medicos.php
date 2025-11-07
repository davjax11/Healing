<?php
/**
 * Vista para "Gestionar Médicos" (Administrador).
 * Esta vista NO usa la plantilla, es una página completa.
 *
 * Variables disponibles:
 * $listaMedicos (array): Lista de médicos cargados desde el controlador.
 * $error (string|null): Mensaje de error (si hubo).
 * $success (string|null): Mensaje de éxito (si hubo).
 */

// Incluir el header
$pageTitle = "Gestionar Médicos";
include_once 'app/views/layout/header.php'; 
?>

<!-- Contenido principal -->
<div class="container mt-0">

    <!-- 1. Formulario para Registrar Nuevo Médico -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-1 p-md-1">
            <h1 class="h3 mb-4">Registrar Nuevo Médico</h1>

            <!-- Mensajes de Alerta -->
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form action="index.php?action=manageMedicos" method="POST">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="nombre" class="form-label">Nombre(s):</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="apellidoPaterno" class="form-label">Apellido Paterno:</label>
                        <input type="text" class="form-control" id="apellidoPaterno" name="apellidoPaterno" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="apellidoMaterno" class="form-label">Apellido Materno:</label>
                        <input type="text" class="form-control" id="apellidoMaterno" name="apellidoMaterno">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="correo" class="form-label">Correo Electrónico:</label>
                        <input type="email" class="form-control" id="correo" name="correo" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="pass" class="form-label">Contraseña Temporal:</label>
                        <input type="password" class="form-control" id="pass" name="pass" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="especialidad" class="form-label">Especialidad:</label>
                        <input type="text" class="form-control" id="especialidad" name="especialidad" placeholder="Ej: Nutrición, Psicología" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="cedulaProfesional" class="form-label">Cédula Profesional:</label>
                        <input type="text" class="form-control" id="cedulaProfesional" name="cedulaProfesional">
                    </div>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary" name="registrarMedico">Registrar Médico</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. Lista de Médicos Existentes -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-md-5">
            <h2 class="h4 mb-4">Médicos Registrados</h2>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nombre Completo</th>
                            <th scope="col">Especialidad</th>
                            <th scope="col">Cédula</th>
                            <th scope="col">Correo</th>
                            <!-- NUEVA COLUMNA "ESTADO" -->
                            <th scope="col">Estado</th>
                            <!-- NUEVA COLUMNA "ACCIONES" -->
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listaMedicos)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">No hay médicos registrados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($listaMedicos as $medico): ?>
                                <tr>
                                    <td><?php echo $medico['idMedico']; ?></td>
                                    <td><?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellidoPaterno']); ?></td>
                                    <td><?php echo htmlspecialchars($medico['especialidad']); ?></td>
                                    <td><?php echo htmlspecialchars($medico['cedulaProfesional']); ?></td>
                                    <td><?php echo htmlspecialchars($medico['correo']); ?></td>
                                    
                                    <!-- Mostrar Estado (Activo/Inactivo) -->
                                    <td>
                                        <?php if ($medico['estado'] == 1): ?>
                                            <span class="badge bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Botones de Acción -->
                                    <td>
                                        <!-- 1. Botón Editar -->
                                        <a href="index.php?action=showEditarMedico&idMedico=<?php echo $medico['idMedico']; ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        
                                        <!-- 2. Botón Desactivar/Activar -->
                                        <?php if ($medico['estado'] == 1): ?>
                                            <a href="index.php?action=desactivarMedico&idMedico=<?php echo $medico['idMedico']; ?>&estado=0" 
                                               class="btn btn-sm btn-outline-danger" 
                                               title="Desactivar"
                                               onclick="return confirm('¿Estás seguro de que deseas DESACTIVAR a este médico?');">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="index.php?action=desactivarMedico&idMedico=<?php echo $medico['idMedico']; ?>&estado=1" 
                                               class="btn btn-sm btn-outline-success" 
                                               title="Activar"
                                               onclick="return confirm('¿Estás seguro de que deseas ACTIVAR a este médico?');">
                                                <i class="bi bi-check-circle-fill"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
</div>

<?php 
// Incluir el footer
include_once 'app/views/layout/footer.php'; 
?>

