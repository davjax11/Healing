<?php
/**
 * Vista de CONTENIDO para "Mis Pacientes" (Médico).
 * Esta vista es "inyectada" por layout_medico.php
 *
 * Variables disponibles:
 * $listaPacientes (array): Lista de pacientes cargada desde el controlador.
 * $activePage (string): 'pacientes'.
 */
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Mis Pacientes</h1>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Nombre Completo</th>
                        <th scope="col">Correo Electrónico</th>
                        <th scope="col">Teléfono</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listaPacientes)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">Aún no tienes pacientes asignados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($listaPacientes as $paciente): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($paciente['nombre'] . ' ' . $paciente['apellidoPaterno']); ?></td>
                                <td><?php echo htmlspecialchars($paciente['correo']); ?></td>
                                <td><?php echo htmlspecialchars($paciente['telefono'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="index.php?action=verPerfilPaciente&idPaciente=<?php echo $paciente['idPaciente']; ?>" 
                                       class="btn btn-sm btn-outline-primary" 
                                       title="Ver Perfil Completo">
                                        <i class="bi bi-person-lines-fill"></i> Ver Perfil
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>