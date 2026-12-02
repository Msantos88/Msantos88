package br.com.barbearia.adapters.web;

import br.com.barbearia.adapters.web.Dtos.AgendamentoAdminDto;
import br.com.barbearia.adapters.web.Dtos.FaltaRequest;
import br.com.barbearia.application.AgendamentoService;
import br.com.barbearia.application.ClienteMarcadoService;
import br.com.barbearia.domain.Agendamento;
import jakarta.validation.Valid;
import org.springframework.format.annotation.DateTimeFormat;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;

import java.time.LocalDate;
import java.util.List;
import java.util.UUID;

@RestController
@RequestMapping("/api/admin/agendamentos")
class AdminController {

    private final AgendamentoService service;
    private final ClienteMarcadoService clientes;

    AdminController(AgendamentoService service, ClienteMarcadoService clientes) {
        this.service = service;
        this.clientes = clientes;
    }

    @GetMapping
    List<AgendamentoAdminDto> listar(@RequestParam @DateTimeFormat(iso = DateTimeFormat.ISO.DATE) LocalDate data) {
        return service.listarDoDia(data).stream().map(this::dto).toList();
    }

    @PostMapping("/{id}/cancelar")
    AgendamentoAdminDto cancelar(@PathVariable UUID id) {
        return dto(service.cancelar(id));
    }

    @PostMapping("/{id}/concluir")
    AgendamentoAdminDto concluir(@PathVariable UUID id) {
        return dto(service.concluir(id));
    }

    /** Cliente não veio. Com percentual informado, ele passa a pagar esse sinal nas próximas reservas. */
    @PostMapping("/{id}/falta")
    AgendamentoAdminDto falta(@PathVariable UUID id, @Valid @RequestBody(required = false) FaltaRequest r) {
        Agendamento a = service.registrarFalta(id);
        if (r != null && r.percentualSinal() != null) {
            String motivo = r.motivo() == null || r.motivo().isBlank()
                    ? "Não compareceu em " + a.getInicio().toLocalDate().format(java.time.format.DateTimeFormatter.ofPattern("dd/MM/yyyy"))
                    : r.motivo();
            clientes.marcar(a.getClienteTelefone(), a.getClienteEmail(), a.getClienteNome(), r.percentualSinal(), motivo);
        }
        return dto(a);
    }

    private AgendamentoAdminDto dto(Agendamento a) {
        return AgendamentoAdminDto.de(a, clientes.percentualExigido(a.getClienteTelefone(), a.getClienteEmail()));
    }
}
